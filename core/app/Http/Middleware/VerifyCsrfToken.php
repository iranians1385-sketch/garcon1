<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;
use Illuminate\Session\TokenMismatchException;
use Closure;
use Illuminate\Http\Request;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        '*ipn*',
        '*webhook*'
    ];

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     *
     * @throws \Illuminate\Session\TokenMismatchException
     */
    public function handle($request, Closure $next)
    {
        try {
            return parent::handle($request, $next);
        } catch (TokenMismatchException $e) {
            // For AJAX requests, return JSON response instead of redirect
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message' => __('Page Expired. Please refresh the page.'),
                    'error' => 'CSRF token mismatch',
                    'code' => 419
                ], 419);
            }

            // For regular requests, redirect to login if authenticated, or show error
            if ($request->user()) {
                // grokbot9: the user is still logged in, only the page's token was stale → back to the form, keep input
                return redirect()->back()
                    ->withInput($request->except(['_token', 'password', 'password_confirmation']))
                    ->with('quick_alert_message', __('The page had been open for a long time; please submit again.'))
                    ->with('quick_alert_type', 'info');
            }

            throw $e;
        }
    }
}
