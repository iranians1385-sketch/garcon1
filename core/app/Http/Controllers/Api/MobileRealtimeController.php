<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MobileRealtimeTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MobileRealtimeController extends Controller
{
    public function token(Request $request, MobileRealtimeTokenService $tokens): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $ttl = (int) config('services.mobile_realtime.token_ttl', 3600);
        $token = $tokens->issue((int) $user->id, $ttl);
        $wsUrl = $tokens->websocketUrl();

        return response()->json([
            'ok' => true,
            'token' => $token,
            'url' => $wsUrl,
            'expires_in' => $ttl,
        ]);
    }
}
