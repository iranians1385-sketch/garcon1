<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\FcmPushService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Example: send a push notification to the authenticated user.
 * Wire this to your domain event / notification flow as needed.
 */
class EmployeePushExampleController extends Controller
{
    public function __invoke(Request $request, FcmPushService $fcm): RedirectResponse
    {
        $fcm->sendToUser(
            userId: $request->user()->id,
            title: 'سفارش جدید',
            body: 'یک سفارش جدید برای مجموعه شما ثبت شد.',
            data: [
                'url' => url('/orders'),
                'type' => 'new_order',
            ]
        );

        return back()->with('success', 'Push notification queued.');
    }
}
