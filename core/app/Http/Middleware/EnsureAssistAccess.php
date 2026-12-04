<?php

namespace App\Http\Middleware;

use App\Models\Post;
use App\Models\User;
use App\Services\People\AssistAccessService;
use App\Services\People\AssistPermissions;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Backend enforcement for every Garcon Assist request.
 *
 * Order of checks (all must pass):
 *   1. authenticated Community Partner identity (never impersonated)
 *   2. target café exists (route-model bound Post)
 *   3. active access grant for this PR + café (created on first Assist entry;
 *      revocation is immediate)
 *   4. active, unexpired Assist session for this PR + café
 *   5. specific permission from the central registry (forbidden = denied)
 *
 * Tenant boundaries for individual entities are asserted again in the
 * controllers/services via AssistPermissions::assertTenant().
 */
class EnsureAssistAccess
{
    public function __construct(
        private AssistPermissions $permissions,
        private AssistAccessService $access
    ) {
    }

    public function handle(Request $request, Closure $next, string $permission = 'assist.cafe.profile.view'): Response
    {
        $user = $request->user();
        abort_unless($user && $user->isCommunityPartner(), 403, 'فقط همراهان جامعه گارسون می‌تونن وارد Assist بشن.');

        $restaurant = $request->route('restaurant');
        if (is_numeric($restaurant)) {
            $restaurant = Post::findOrFail((int) $restaurant);
        }
        abort_unless($restaurant instanceof Post, 404);
        $restaurant->loadMissing('user:id,name');
        $owner = $restaurant->user;
        abort_unless($owner instanceof User, 404);

        $grant = $this->permissions->openAccessGrantFor($user, $restaurant);
        abort_unless($grant !== null, 403, 'برای این مجموعه دسترسی Assist فعال نداری.');

        $session = $this->access->currentSession($request, $user, $restaurant);
        if ($session === null) {
            if ($request->expectsJson()) {
                abort(403, 'نشست Assist فعال نیست یا منقضی شده است.');
            }

            return redirect()
                ->route('people.assist.index')
                ->with('error', 'برای همراهی با این مجموعه اول وارد فضای Assist شو.');
        }

        if (!$this->permissions->grantHas($grant, $permission)) {
            $this->access->audit($request, $session, $grant, 'assist.access.denied', $permission, [
                'path' => $request->path(),
            ]);

            abort(403, 'این کار در محدوده دسترسی Assist تو نیست.');
        }

        $request->attributes->set('assist_grant', $grant);
        $request->attributes->set('assist_session', $session);
        $request->attributes->set('assist_restaurant', $restaurant);
        $request->attributes->set('assist_owner', $owner);

        if (
            str_starts_with($permission, 'assist.loyalty.')
            || str_starts_with($permission, 'assist.inventory.')
            || str_starts_with($permission, 'assist.access.')
        ) {
            $this->access->audit($request, $session, $grant, 'assist.section.accessed', $permission, [
                'path' => $request->path(),
                'method' => $request->method(),
            ]);
            $this->access->touchInteraction($grant);
        }

        return $next($request);
    }
}
