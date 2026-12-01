<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderPayment extends Model
{
    public const METHOD_CASH = 'cash';

    public const METHOD_CARD_TRANSFER = 'card_transfer';

    public const METHOD_POS = 'pos';

    public const METHOD_OPEN_ACCOUNT = 'open_account';

    public const METHODS = [
        self::METHOD_CASH,
        self::METHOD_CARD_TRANSFER,
        self::METHOD_POS,
        self::METHOD_OPEN_ACCOUNT,
    ];

    public const LABELS = [
        self::METHOD_CASH => 'نقدی',
        self::METHOD_CARD_TRANSFER => 'کارت به کارت',
        self::METHOD_POS => 'دستگاه پوز',
        self::METHOD_OPEN_ACCOUNT => 'حساب باز',
    ];
    protected $guarded = [];

    protected $casts = [
        'amount' => 'integer',
        'recorded_by' => 'integer',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public static function label(?string $method): string
    {
        return self::LABELS[$method] ?? (string) $method;
    }

    /**
     * @param  array<int, array{method: string, amount: int}>  $rows
     */
    public static function summaryLabel(array $rows): string
    {
        if ($rows === []) {
            return '';
        }

        if (count($rows) === 1) {
            return self::label($rows[0]['method'] ?? '');
        }

        return collect($rows)
            ->map(function (array $row) {
                return self::label($row['method'] ?? '').' '.price_format($row['amount'] ?? 0);
            })
            ->implode(' + ');
    }
}
