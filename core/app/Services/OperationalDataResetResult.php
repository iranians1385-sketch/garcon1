<?php

namespace App\Services;

class OperationalDataResetResult
{
    public function __construct(
        public readonly int $userId,
        public readonly array $postIds,
        public readonly array $counts,
    ) {
    }

    public function summaryMessage(): string
    {
        return ___('Operational data reset success summary', [
            'orders' => $this->counts['orders'] ?? 0,
            'transactions' => $this->counts['transactions'] ?? 0,
            'settlements' => $this->counts['settlements'] ?? 0,
            'salary_payments' => $this->counts['salary_payments'] ?? 0,
            'waiter_calls' => $this->counts['waiter_calls'] ?? 0,
            'post_views' => $this->counts['post_views'] ?? 0,
            'sales_rep_earnings' => $this->counts['sales_rep_earnings'] ?? 0,
            'staff_balances_reset' => $this->counts['staff_balances_reset'] ?? 0,
            'restaurants_reset' => count($this->postIds),
        ]);
    }
}
