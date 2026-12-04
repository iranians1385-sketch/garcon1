<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Community Partners may use only the explicit Assist dashboard/workspace.
 * All regular owner routes stop here and return the user to the safe panel.
 */
class EnsureNotCommunityPartner
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isCommunityPartner()) {
            if ($request->expectsJson()) {
                abort(403, 'برای این بخش دسترسی همراهی فعال نیست.');
            }

            quick_alert_error('برای این بخش دسترسی همراهی نداری؛ اطلاعات حساس محافظت شده‌اند.');

            return redirect()->route('dashboard');
        }

        return $next($request);
    }
}
