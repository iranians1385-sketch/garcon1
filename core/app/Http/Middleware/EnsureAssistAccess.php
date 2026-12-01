<?php

namespace App\Http\Middleware;

use App\Models\Post;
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
 *   3. active access grant for this PR + café (revocation is immediate)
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

        $grant = $this->permissions->activeGrantFor($user, $restaurant);
        abort_unless($grant !== null, 403, 'برای این کافه دسترسی Assist فعال نداری.');

        $session = $this->access->currentSession($request, $user, $restaurant);
        if ($session === null) {
            if ($request->expectsJson()) {
                abort(403, 'نشست Assist فعال نیست یا منقضی شده است.');
            }

            return redirect()
                ->route('people.assist.index')
                ->with('error', 'برای کمک به این کافه اول وارد فضای Assist شو.');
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

        return $next($request);
    }
}
