<?php

namespace App\Http\Controllers\People;

use App\Http\Controllers\Controller;
use App\Http\Controllers\User\LoyaltyController;
use App\Models\Post;
use App\Models\RestaurantCustomer;
use Illuminate\Http\Request;

class AssistLoyaltyController extends Controller
{
    public function dashboard(Request $request, Post $restaurant)
    {
        $request->query->set('restaurant_id', $restaurant->id);

        return app(LoyaltyController::class)->dashboard($request);
    }

    public function customers(Request $request, Post $restaurant)
    {
        $request->query->set('restaurant_id', $restaurant->id);

        return app(LoyaltyController::class)->customers($request);
    }

    public function customerShow(Request $request, Post $restaurant, RestaurantCustomer $customer)
    {
        abort_unless((int) $customer->restaurant_id === (int) $restaurant->id, 404);

        return app(LoyaltyController::class)->customerShow($request, $customer);
    }
}
