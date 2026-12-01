<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\DeviceTokenController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\MobileRealtimeController;
use App\Http\Controllers\User\PostController;
use App\Http\Controllers\User\LoyaltyController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/device-token', [DeviceTokenController::class, 'store']);
    Route::delete('/device-token', [DeviceTokenController::class, 'destroy']);
    Route::post('/mobile/realtime-token', [MobileRealtimeController::class, 'token']);
});

// Menu API Routes (Public)
Route::get('/menu/{slug}', [MenuController::class, 'getMenuData']);

// Order API Routes (Public)
Route::post('/{restaurant}/send-order-api', [PostController::class, 'sendOrderApi']);
Route::post('/order/otp/send-api', [PostController::class, 'sendOrderOtpApi']);
Route::post('/order/otp/verify-api', [PostController::class, 'verifyOrderOtpApi']);
Route::get('/loyalty/wallet', [LoyaltyController::class, 'wallet']);
Route::post('/loyalty/preview', [LoyaltyController::class, 'preview']);
