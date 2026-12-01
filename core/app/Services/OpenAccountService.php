<?php

namespace App\Services;

use App\Models\OpenAccountAllocation;
use App\Models\OpenAccountCharge;
use App\Models\OpenAccountSettlement;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\RestaurantCustomer;
use App\Services\Loyalty\CustomerService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OpenAccountService
{
    public const SETTLEMENT_METHODS = [
        OrderPayment::METHOD_CASH,
        OrderPayment::METHOD_CARD_TRANSFER,
        OrderPayment::METHOD_POS,
    ];

    public function __construct(
        protected CustomerService $customerService
    ) {
    }

    /**
     * @param  array<int, array{method: string, amount: int}>  $tenders
     */
    public function openAccountAmountFromTenders(array $tenders): int
    {
        $total = 0;
        foreach ($tenders as $row) {
            if (($row['method'] ?? '') === OrderPayment::METHOD_OPEN_ACCOUNT) {
                $total += (int) ($row['amount'] ?? 0);
            }
        }

        return $total;
    }

    /**
     * @param  array{customer_name?: string, phone?: string}|null  $customerInfo
     */
    public function syncChargeForOrder(
        Order $order,
        int $openAmount,
        ?array $customerInfo = null,
        ?int $recordedBy = null
    ): ?OpenAccountCharge {
        $existing = OpenAccountCharge::query()
            ->where('order_id', $order->id)
            ->lockForUpdate()
            ->first();

        if ($openAmount <= 0) {
            if ($existing) {
                $this->voidRemaining($existing);
            }

            return $existing?->fresh();
        }

        $customer = $this->resolveCustomerForCharge($order, $customerInfo, $existing);

        if ($existing) {
            if ((int) $existing->settled_amount > $openAmount) {
                throw new InvalidArgumentException(
                    'مبلغ حساب باز نمی‌تواند کمتر از مبلغ قبلاً تسویه‌شده ('.price_format($existing->settled_amount).' تومان) باشد.'
                );
            }

            if ((int) $existing->customer_id !== (int) $customer->id && (int) $existing->settled_amount > 0) {
                throw new InvalidArgumentException('پس از تسویه بخشی از بدهی، مشتری قابل تغییر نیست.');
            }

            $existing->customer_id = $customer->id;
            $existing->restaurant_id = (int) $order->restaurant_id;
            $existing->amount = $openAmount;
            $existing->recorded_by = $recordedBy ?? $existing->recorded_by;
            $existing->voided_at = null;
            if ($existing->status === OpenAccountCharge::STATUS_VOIDED) {
                $existing->status = OpenAccountCharge::STATUS_OPEN;
            }
            $existing->refreshStatus();
            $existing->save();

            $this->attachCustomerToOrder($order, $customer);

            return $existing->fresh();
        }

        $charge = OpenAccountCharge::query()->create([
            'restaurant_id' => (int) $order->restaurant_id,
            'customer_id' => $customer->id,
            'order_id' => $order->id,
            'amount' => $openAmount,
            'settled_amount' => 0,
            'status' => OpenAccountCharge::STATUS_OPEN,
            'recorded_by' => $recordedBy,
        ]);

        $this->attachCustomerToOrder($order, $customer);

        return $charge;
    }

    /**
     * Close unsettled remainder when an order is cancelled.
     */
    public function voidUnsettledForOrder(Order $order): void
    {
        $charge = OpenAccountCharge::query()
            ->where('order_id', $order->id)
            ->lockForUpdate()
            ->first();

        if ($charge) {
            $this->voidRemaining($charge);
        }
    }

    public function orderHasOpenBalance(Order $order): bool
    {
        $charge = OpenAccountCharge::query()
            ->where('order_id', $order->id)
            ->whereIn('status', [OpenAccountCharge::STATUS_OPEN, OpenAccountCharge::STATUS_PARTIAL])
            ->first();

        return $charge && $charge->remainingAmount() > 0;
    }

    public function remainingForOrder(Order $order): int
    {
        $charge = OpenAccountCharge::query()->where('order_id', $order->id)->first();

        return $charge ? $charge->remainingAmount() : 0;
    }

    public function customerBalance(int $restaurantId, int $customerId): int
    {
        return (int) OpenAccountCharge::query()
            ->where('restaurant_id', $restaurantId)
            ->where('customer_id', $customerId)
            ->whereIn('status', [OpenAccountCharge::STATUS_OPEN, OpenAccountCharge::STATUS_PARTIAL])
            ->get()
            ->sum(fn (OpenAccountCharge $charge) => $charge->remainingAmount());
    }

    /**
     * @return array{total_balance: int, debtor_customers: int, open_orders: int}
     */
    public function restaurantSummary(int $restaurantId): array
    {
        $charges = OpenAccountCharge::query()
            ->where('restaurant_id', $restaurantId)
            ->whereIn('status', [OpenAccountCharge::STATUS_OPEN, OpenAccountCharge::STATUS_PARTIAL])
            ->get();

        $total = 0;
        $customerIds = [];
        $openOrders = 0;

        foreach ($charges as $charge) {
            $remaining = $charge->remainingAmount();
            if ($remaining <= 0) {
                continue;
            }
            $total += $remaining;
            $customerIds[$charge->customer_id] = true;
            $openOrders++;
        }

        return [
            'total_balance' => $total,
            'debtor_customers' => count($customerIds),
            'open_orders' => $openOrders,
        ];
    }

    /**
     * @return Collection<int, array{id: int, name: ?string, phone: string, balance: int, open_orders: int, last_charge_at: ?string}>
     */
    public function customersWithBalance(int $restaurantId, ?string $search = null): Collection
    {
        $charges = OpenAccountCharge::query()
            ->where('restaurant_id', $restaurantId)
            ->whereIn('status', [OpenAccountCharge::STATUS_OPEN, OpenAccountCharge::STATUS_PARTIAL])
            ->with('customer')
            ->orderByDesc('id')
            ->get();

        $grouped = [];

        foreach ($charges as $charge) {
            $remaining = $charge->remainingAmount();
            if ($remaining <= 0 || !$charge->customer) {
                continue;
            }

            $customer = $charge->customer;
            $id = (int) $customer->id;

            if (!isset($grouped[$id])) {
                $grouped[$id] = [
                    'id' => $id,
                    'name' => $customer->name,
                    'phone' => $customer->phone,
                    'balance' => 0,
                    'open_orders' => 0,
                    'last_charge_at' => null,
                ];
            }

            $grouped[$id]['balance'] += $remaining;
            $grouped[$id]['open_orders']++;

            $at = optional($charge->created_at)?->toIso8601String();
            if ($at && ($grouped[$id]['last_charge_at'] === null || $at > $grouped[$id]['last_charge_at'])) {
                $grouped[$id]['last_charge_at'] = $at;
            }
        }

        $rows = collect(array_values($grouped));

        if ($search !== null && trim($search) !== '') {
            $needle = mb_strtolower(trim($search));
            $digitNeedle = preg_replace('/\D+/', '', to_english_digits($needle)) ?: '';
            $rows = $rows->filter(function (array $row) use ($needle, $digitNeedle) {
                $name = mb_strtolower((string) ($row['name'] ?? ''));
                $phone = (string) ($row['phone'] ?? '');
                if ($needle !== '' && (str_contains($name, $needle) || str_contains(mb_strtolower($phone), $needle))) {
                    return true;
                }
                if ($digitNeedle !== '' && str_contains(preg_replace('/\D+/', '', $phone) ?: '', $digitNeedle)) {
                    return true;
                }

                return false;
            })->values();
        }

        return $rows->sortByDesc('balance')->values();
    }

    /**
     * @return array{
     *     customer: array{id: int, name: ?string, phone: string, balance: int},
     *     charges: array<int, array<string, mixed>>,
     *     settlements: array<int, array<string, mixed>>
     * }
     */
    public function customerDetail(int $restaurantId, int $customerId): array
    {
        $customer = RestaurantCustomer::query()
            ->where('restaurant_id', $restaurantId)
            ->whereKey($customerId)
            ->firstOrFail();

        $charges = OpenAccountCharge::query()
            ->where('restaurant_id', $restaurantId)
            ->where('customer_id', $customerId)
            ->with('order')
            ->orderByDesc('id')
            ->get()
            ->map(fn (OpenAccountCharge $charge) => [
                'id' => $charge->id,
                'order_id' => $charge->order_id,
                'amount' => (int) $charge->amount,
                'settled_amount' => (int) $charge->settled_amount,
                'remaining' => $charge->remainingAmount(),
                'status' => $charge->status,
                'status_label' => $this->chargeStatusLabel($charge->status),
                'created_at' => optional($charge->created_at)?->toIso8601String(),
                'order_price' => $charge->order ? (int) round((float) $charge->order->price) : null,
            ])
            ->all();

        $settlements = OpenAccountSettlement::query()
            ->where('restaurant_id', $restaurantId)
            ->where('customer_id', $customerId)
            ->orderByDesc('id')
            ->get()
            ->map(fn (OpenAccountSettlement $settlement) => [
                'id' => $settlement->id,
                'amount' => (int) $settlement->amount,
                'method' => $settlement->method,
                'method_label' => OrderPayment::label($settlement->method),
                'note' => $settlement->note,
                'created_at' => optional($settlement->created_at)?->toIso8601String(),
            ])
            ->all();

        return [
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'balance' => $this->customerBalance($restaurantId, $customer->id),
            ],
            'charges' => $charges,
            'settlements' => $settlements,
        ];
    }

    public function settle(
        int $restaurantId,
        int $customerId,
        int $amount,
        string $method,
        ?int $recordedBy = null,
        ?string $note = null
    ): OpenAccountSettlement {
        if ($amount <= 0) {
            throw new InvalidArgumentException('مبلغ تسویه باید بیشتر از صفر باشد.');
        }

        if (!in_array($method, self::SETTLEMENT_METHODS, true)) {
            throw new InvalidArgumentException('روش دریافت تسویه نامعتبر است.');
        }

        return DB::transaction(function () use ($restaurantId, $customerId, $amount, $method, $recordedBy, $note) {
            $customer = RestaurantCustomer::query()
                ->where('restaurant_id', $restaurantId)
                ->whereKey($customerId)
                ->lockForUpdate()
                ->first();

            if (!$customer) {
                throw new InvalidArgumentException('مشتری یافت نشد.');
            }

            $charges = OpenAccountCharge::query()
                ->where('restaurant_id', $restaurantId)
                ->where('customer_id', $customerId)
                ->whereIn('status', [OpenAccountCharge::STATUS_OPEN, OpenAccountCharge::STATUS_PARTIAL])
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $balance = $charges->sum(fn (OpenAccountCharge $charge) => $charge->remainingAmount());
            if ($amount > $balance) {
                throw new InvalidArgumentException(
                    'مبلغ تسویه بیشتر از مانده ('.price_format($balance).' تومان) است.'
                );
            }

            $settlement = OpenAccountSettlement::query()->create([
                'restaurant_id' => $restaurantId,
                'customer_id' => $customerId,
                'amount' => $amount,
                'method' => $method,
                'recorded_by' => $recordedBy,
                'note' => $note,
            ]);

            $left = $amount;
            foreach ($charges as $charge) {
                if ($left <= 0) {
                    break;
                }

                $remaining = $charge->remainingAmount();
                if ($remaining <= 0) {
                    continue;
                }

                $apply = min($left, $remaining);
                OpenAccountAllocation::query()->create([
                    'settlement_id' => $settlement->id,
                    'charge_id' => $charge->id,
                    'amount' => $apply,
                ]);

                $charge->settled_amount = (int) $charge->settled_amount + $apply;
                $charge->refreshStatus();
                $charge->save();
                $left -= $apply;
            }

            if ($left > 0) {
                throw new InvalidArgumentException('تخصیص مبلغ تسویه کامل نشد.');
            }

            return $settlement->fresh();
        });
    }

    /**
     * @return array{found: bool, customer: ?array{id: int, name: ?string, phone: string, balance: int}}
     */
    public function lookupByPhone(int $restaurantId, string $phone): array
    {
        $normalized = normalize_iranian_mobile($phone);
        if (!$normalized) {
            return ['found' => false, 'customer' => null];
        }

        $customer = $this->customerService->findByPhone($restaurantId, $normalized);
        if (!$customer) {
            return ['found' => false, 'customer' => null];
        }

        return [
            'found' => true,
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'balance' => $this->customerBalance($restaurantId, $customer->id),
            ],
        ];
    }

    protected function voidRemaining(OpenAccountCharge $charge): void
    {
        if ($charge->status === OpenAccountCharge::STATUS_VOIDED) {
            return;
        }

        if ((int) $charge->settled_amount <= 0) {
            $charge->status = OpenAccountCharge::STATUS_VOIDED;
            $charge->voided_at = now();
            $charge->amount = 0;
            $charge->save();

            return;
        }

        // Keep settled portion; close remainder.
        $charge->amount = (int) $charge->settled_amount;
        $charge->voided_at = now();
        $charge->refreshStatus();
        $charge->save();
    }

    /**
     * @param  array{customer_name?: string, phone?: string}|null  $customerInfo
     */
    protected function resolveCustomerForCharge(
        Order $order,
        ?array $customerInfo,
        ?OpenAccountCharge $existing
    ): RestaurantCustomer {
        $name = trim((string) ($customerInfo['customer_name'] ?? $order->customer_name ?? ''));
        $phoneRaw = trim((string) ($customerInfo['phone'] ?? $order->phone_number ?? ''));
        $phone = normalize_iranian_mobile($phoneRaw);

        if (!$phone) {
            throw new InvalidArgumentException('برای حساب باز، شماره موبایل معتبر ایرانی الزامی است.');
        }

        if ($name === '' || $name === 'بدون اطلاعات مشتری') {
            throw new InvalidArgumentException('برای حساب باز، نام مشتری الزامی است.');
        }

        if ($order->phone_number !== $phone || $order->customer_name !== $name) {
            $order->phone_number = $phone;
            $order->customer_name = $name;
            $order->save();
        }

        $customer = $this->customerService->upsertFromOrder($order);
        if (!$customer) {
            throw new InvalidArgumentException('ثبت مشتری برای حساب باز ممکن نشد.');
        }

        if ($existing && (int) $existing->settled_amount > 0 && (int) $existing->customer_id !== (int) $customer->id) {
            throw new InvalidArgumentException('پس از تسویه بخشی از بدهی، مشتری قابل تغییر نیست.');
        }

        return $customer;
    }

    protected function attachCustomerToOrder(Order $order, RestaurantCustomer $customer): void
    {
        if ((int) ($order->customer_id ?? 0) !== (int) $customer->id) {
            $order->customer_id = $customer->id;
            $order->save();
        }
    }

    protected function chargeStatusLabel(string $status): string
    {
        return match ($status) {
            OpenAccountCharge::STATUS_OPEN => 'باز',
            OpenAccountCharge::STATUS_PARTIAL => 'نیمه‌تسویه',
            OpenAccountCharge::STATUS_SETTLED => 'تسویه‌شده',
            OpenAccountCharge::STATUS_VOIDED => 'باطل‌شده',
            default => $status,
        };
    }
}
