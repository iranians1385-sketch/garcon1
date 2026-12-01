<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Community Partners never enter the café-owner panel. Their only way into
 * a café workspace is Garcon Assist, under a grant and an audit trail.
 */
class EnsureNotCommunityPartner
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isCommunityPartner()) {
            return redirect()->route('people.home');
        }

        return $next($request);
    }
}
