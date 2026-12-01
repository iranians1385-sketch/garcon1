<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CommunityPartnerMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        if (!$user->isCommunityPartner()) {
            if ($user->isAdmin()) {
                return redirect()->route('people.admin.index');
            }

            abort(403, 'این فضا برای همراهان جامعه گارسون است.');
        }

        return $next($request);
    }
}
