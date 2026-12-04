<?php

namespace App\Services\People;

use App\Models\AssistAuditLog;
use App\Models\AssistGrant;
use App\Models\AssistSession;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Starts/ends Assist sessions and writes the audit trail.
 *
 * The Community Partner remains the authenticated actor. The café owner is
 * only a separately resolved target context; requests never authenticate as
 * the owner. Open-access grants are created on first entry and can still be
 * revoked by Garcon management.
 */
class AssistAccessService
{
    public const SESSION_KEY = 'assist_session_id';

    public function __construct(private AssistPermissions $permissions)
    {
    }

    public function startSession(Request $request, User $user, Post $restaurant): AssistSession
    {
        $grant = $this->permissions->openAccessGrantFor($user, $restaurant);
        abort_unless($grant !== null, 403, 'برای این مجموعه دسترسی Assist فعال نداری.');

        return DB::transaction(function () use ($request, $user, $restaurant, $grant) {
            $existing = $this->currentSession($request, $user, $restaurant);
            if ($existing) {
                return $existing;
            }

            $session = AssistSession::create([
                'grant_id' => $grant->id,
                'pr_user_id' => $user->id,
                'restaurant_id' => $restaurant->id,
                'started_at' => now(),
                'expires_at' => now()->addMinutes(min(60, max(5, (int) config('assist.session_ttl_minutes', 60)))),
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 512),
            ]);

            $request->session()->put(self::SESSION_KEY, $session->id);

            $this->audit($request, $session, $grant, 'assist.session.started', null, [
                'restaurant_title' => $restaurant->title,
            ]);

            return $session;
        });
    }

    public function currentSession(Request $request, User $user, Post $restaurant): ?AssistSession
    {
        $sessionId = $request->session()->get(self::SESSION_KEY);
        if (!$sessionId) {
            return null;
        }

        $session = AssistSession::query()->with('grant')->find($sessionId);

        if (!$session
            || (int) $session->pr_user_id !== (int) $user->id
            || (int) $session->restaurant_id !== (int) $restaurant->id
            || !$session->isActive()) {
            $request->session()->forget(self::SESSION_KEY);
            return null;
        }

        return $session;
    }

    public function currentSessionForActor(Request $request, User $user): ?AssistSession
    {
        $sessionId = $request->session()->get(self::SESSION_KEY);
        if (!$sessionId) {
            return null;
        }

        $session = AssistSession::query()
            ->with(['grant', 'restaurant.user:id,name'])
            ->find($sessionId);
        $grant = $session?->grant;
        $restaurant = $session?->restaurant;

        if (!$session
            || (int) $session->pr_user_id !== (int) $user->id
            || !$session->isActive()
            || !$grant
            || (int) $grant->pr_user_id !== (int) $user->id
            || (int) $grant->restaurant_id !== (int) $session->restaurant_id
            || !$restaurant
            || !$restaurant->user) {
            $request->session()->forget(self::SESSION_KEY);
            return null;
        }

        return $session;
    }

    public function endSession(Request $request, User $user, Post $restaurant): void
    {
        $session = $this->currentSession($request, $user, $restaurant);
        if ($session) {
            $this->audit($request, $session, $session->grant, 'assist.session.ended', null, []);
            $session->end();
        }

        $request->session()->forget(self::SESSION_KEY);
    }

    /**
     * Record an Assist action. Attribution is always the real PR account.
     */
    public function audit(
        Request $request,
        ?AssistSession $session,
        ?AssistGrant $grant,
        string $action,
        ?string $permission = null,
        array $metadata = [],
        ?string $entityType = null,
        ?int $entityId = null
    ): AssistAuditLog {
        return AssistAuditLog::create([
            'session_id' => $session?->id,
            'grant_id' => $grant?->id,
            'pr_user_id' => $request->user()->id,
            'restaurant_id' => $session?->restaurant_id ?? $grant?->restaurant_id,
            'action' => $action,
            'permission' => $permission,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'metadata' => $metadata,
            'ip_address' => $request->ip(),
        ]);
    }

    public function touchInteraction(AssistGrant $grant): void
    {
        $grant->forceFill(['last_interaction_at' => now()])->save();
    }
}
