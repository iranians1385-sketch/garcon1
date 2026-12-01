<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckUserPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @param  string  $permissions - Comma separated list of permissions that can access the route
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next, ...$permissions): Response
    {
        if (!Auth::check()) {
            // اگر کاربر لاگین نباشه، به صفحه لاگین هدایت بشه
            return redirect()->route('login');
        }

        // تبدیل آرایه پرمیشن‌ها به رشته و سپس به آرایه
        $permissionsString = implode(',', $permissions);
        $allowedPermissions = explode(',', $permissionsString);



        // بررسی اینکه آیا کاربر یکی از پرمیشن‌های مجاز رو داره یا نه
        if (Auth::user()->hasPermission($allowedPermissions)) {
            return $next($request);
        }

        $user = Auth::user();
        if (method_exists($user, 'isWaiter') && $user->isWaiter()) {
            $fallbackRoute = 'garcon.floor';
        } else {
            $fallbackRoute = $user->hasPermission('dashboard.view')
                ? 'dashboard'
                : ($user->hasPermission('orders.view') ? 'venues.orders' : 'settings');
        }

        // اگر کاربر پرمیشن مناسب نداشته باشه، خطای دسترسی نمایش بده
        return redirect()->route($fallbackRoute)->with('error', 'شما مجوز دسترسی به این بخش را ندارید.');
    }
}
