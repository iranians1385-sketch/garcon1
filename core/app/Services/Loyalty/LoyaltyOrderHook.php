<?php

namespace App\Services\Loyalty;

use App\Models\Menu;
use App\Models\MenuExtra;
use App\Models\MenuVariant;
use App\Models\Order;
use Illuminate\Support\Facades\Log;

class LoyaltyOrderHook
{
    public function __construct(
        private LoyaltyCheckoutService $checkoutService,
    ) {
    }

    public function earnIfEligible(Order $order): void
    {
        try {
            if (!$order->phone_number || $order->status === 'cancelled') {
                return;
            }

            $this->checkoutService->finalizeEarn($order->fresh());
        } catch (\Throwable $exception) {
            Log::warning('Loyalty earn failed', [
                'order_id' => $order->id,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * @param  array<int, object>  $items
     * @return array<int, array{id:int, price:int, quantity:int}>
     */
    public function buildCartItems(array $items): array
    {
        $cart = [];

        foreach ($items as $item) {
            $menu = Menu::find($item->id ?? null);
            if (!$menu) {
                continue;
            }

            $price = (int) $menu->price;
            if (isset($item->item_price) && is_numeric($item->item_price)) {
                $price = (int) round((float) $item->item_price);
            } elseif (isset($item->unit_price) && is_numeric($item->unit_price)) {
                $price = (int) round((float) $item->unit_price);
            } else {
                if (is_numeric($item->variants ?? null)) {
                    $variant = MenuVariant::where('menu_id', $menu->id)->find($item->variants);
                    if ($variant) {
                        $price = (int) $menu->resolveVariantUnitPrice($variant);
                    }
                }

                foreach ($item->extras ?? [] as $extra) {
                    $menuExtra = MenuExtra::find($extra->id ?? null);
                    if ($menuExtra) {
                        $price += (int) $menuExtra->price;
                    }
                }
            }

            $cart[] = [
                'id' => (int) $menu->id,
                'price' => $price,
                'quantity' => max(1, (int) ($item->quantity ?? 1)),
            ];
        }

        return $cart;
    }
}
