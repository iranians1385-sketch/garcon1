<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Permanently redirect www.* to the apex host so Google sees one canonical origin.
 */
class ForceNonWwwRedirect
{
    public function handle(Request $request, Closure $next)
    {
        $host = strtolower($request->getHost());

        if (str_starts_with($host, 'www.')) {
            $target = $request->getScheme().'://'.substr($host, 4).$request->getRequestUri();

            return redirect()->to($target, 301);
        }

        return $next($request);
    }
}
