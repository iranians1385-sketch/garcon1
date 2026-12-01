<?php

namespace App\Models;

use Cviebrock\EloquentSluggable\Sluggable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    use HasFactory, Sluggable;

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array<string>|bool
     */
    protected $guarded = [];

    /**
     * Return the sluggable configuration array for this model.
     *
     * @return array
     */
    public function sluggable(): array
    {
        return [
            'slug' => [
                'source' => 'title',
            ],
        ];
    }

    /**
     * Relationships
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function views()
    {
        return $this->hasMany(PostView::class);
    }

    public function assistGrants()
    {
        return $this->hasMany(AssistGrant::class, 'restaurant_id');
    }

    public function cafeContacts()
    {
        return $this->hasMany(CafeContact::class, 'restaurant_id');
    }

    public function journalEntries()
    {
        return $this->hasMany(PrJournalEntry::class, 'restaurant_id');
    }

    public function options()
    {
        return $this->hasMany(PostOption::class);
    }

    public function menu_categories()
    {
        return $this->hasMany(MenuCategory::class, 'restaurant_id')
            ->with(['subcategories', 'menus'])
            ->whereNull('parent')
            ->orderBy('position');
    }

    public function image_menus()
    {
        return $this->hasMany(ImageMenu::class, 'restaurant_id')
            ->orderBy('position');
    }

    /**
     * مواد اولیه این مجموعه
     */
    public function ingredients()
    {
        return $this->hasMany(Ingredient::class);
    }

    public function seatingZones()
    {
        return $this->hasMany(SeatingZone::class, 'restaurant_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function restaurantTables()
    {
        return $this->hasMany(RestaurantTable::class, 'restaurant_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * محصولات منوی این مجموعه
     */
    public function menu()
    {
        // Use restaurant_id as foreign key since post_id might not be populated in old data
        return $this->hasMany(Menu::class, 'restaurant_id');
    }

    public const ORDER_JOURNEY_PROTECTED_STEP_KEYS = ['awaiting_payment'];

    /**
     * Default order journey templates for each order type.
     *
     * @return array
     */
    public static function getDefaultOrderJourneyConfig(): array
    {
        $onTableGatewaySteps = self::defaultGatewayJourneySteps('on-table');
        $takeawayGatewaySteps = self::defaultGatewayJourneySteps('takeaway');
        $deliverySteps = self::defaultGatewayJourneySteps('delivery');

        return [
            'on-table' => [
                'name' => 'سفارش داخل سالن',
                'steps' => $onTableGatewaySteps,
                'payment_modes' => [
                    'gateway' => ['steps' => $onTableGatewaySteps],
                    'on_table' => ['steps' => self::defaultOnTablePaymentJourneySteps('on-table')],
                ],
            ],
            'takeaway' => [
                'name' => 'سفارش بیرون‌بر',
                'steps' => $takeawayGatewaySteps,
                'payment_modes' => [
                    'gateway' => ['steps' => $takeawayGatewaySteps],
                    'on_table' => ['steps' => self::defaultOnTablePaymentJourneySteps('takeaway')],
                ],
            ],
            'delivery' => [
                'name' => 'سفارش تحویل',
                'steps' => $deliverySteps,
            ],
        ];
    }

    protected static function defaultJourneyStep(
        string $stepKey,
        string $title,
        string $customerText,
        int $sortOrder,
        string $smsTemplate = '',
        bool $notifyOnEnter = false
    ): array {
        return [
            'step_key' => $stepKey,
            'title' => $title,
            'customer_text' => $customerText,
            'sms_template' => $smsTemplate,
            'is_enabled' => true,
            'notify_on_enter' => $notifyOnEnter,
            'sort_order' => $sortOrder,
        ];
    }

    protected static function defaultAwaitingPaymentStep(int $sortOrder = 1): array
    {
        return self::defaultJourneyStep(
            'awaiting_payment',
            'در انتظار پرداخت',
            'سفارش شما در انتظار پرداخت است.',
            $sortOrder,
            'سلام %customer_name%، سفارش #%order_id% در %restaurant% ثبت شد. مبلغ قابل پرداخت: %amount%. لطفاً برای پرداخت به مجموعه مراجعه کنید.' . "\n" . 'فاکتور: %invoice_url%',
            true
        );
    }

    /**
     * Online-payment journey: 3 default steps (admins can add more).
     */
    protected static function defaultGatewayJourneySteps(string $type): array
    {
        $texts = [
            'on-table' => [
                'pending_customer' => 'سفارش شما ثبت شد و در صف بررسی قرار گرفت.',
                'pending_sms' => 'سفارش شما ثبت شد. شماره سفارش: %order_id%',
                'completed_customer' => 'سفارش شما با موفقیت تکمیل شد.',
                'completed_title' => 'تکمیل شده',
            ],
            'takeaway' => [
                'pending_customer' => 'سفارش بیرون‌بر شما ثبت شد.',
                'pending_sms' => 'سفارش بیرون‌بر شما ثبت شد. شماره سفارش: %order_id%',
                'completed_customer' => 'سفارش شما با موفقیت تکمیل شد.',
                'completed_title' => 'تکمیل شده',
            ],
            'delivery' => [
                'pending_customer' => 'سفارش تحویل شما ثبت شد.',
                'pending_sms' => 'سفارش تحویل شما ثبت شد. شماره سفارش: %order_id%',
                'completed_customer' => 'سفارش شما تحویل داده شد.',
                'completed_title' => 'تحویل',
            ],
        ];

        $copy = $texts[$type] ?? $texts['on-table'];

        return [
            self::defaultJourneyStep('pending', 'در انتظار تایید', $copy['pending_customer'], 1, $copy['pending_sms']),
            self::defaultJourneyStep(
                'confirmed',
                'تایید سفارش',
                'سفارش شما تایید شد و در حال آماده‌سازی است.',
                2,
                $type === 'delivery'
                    ? 'سفارش شما تایید شد و در صف ارسال قرار گرفت.'
                    : 'سفارش شما تایید شد و به زودی آماده خواهد شد.'
            ),
            self::defaultJourneyStep('completed', $copy['completed_title'], $copy['completed_customer'], 3),
        ];
    }

    /**
     * Pay-at-location journey: awaiting_payment + confirmed + completed (3 steps).
     */
    protected static function defaultOnTablePaymentJourneySteps(string $type): array
    {
        $gatewaySteps = self::defaultGatewayJourneySteps($type);
        $tailSteps = array_values(array_filter(
            $gatewaySteps,
            static fn (array $step) => ($step['step_key'] ?? '') !== 'pending'
        ));

        $steps = array_merge([self::defaultAwaitingPaymentStep()], $tailSteps);

        foreach ($steps as $index => &$step) {
            $step['sort_order'] = $index + 1;
        }
        unset($step);

        return $steps;
    }

    public function getOrderJourneyConfig(): array
    {
        $postOptions = post_options($this->id, 'restaurant_order_journeys', []);
        if ($postOptions === false) {
            $postOptions = [];
        }

        if (is_object($postOptions)) {
            $postOptions = json_decode(json_encode($postOptions), true);
        }

        if (!is_array($postOptions)) {
            $postOptions = [];
        }

        // اگر داده‌ای ذخیره شده، آن را return کن - default را merge نکن
        if (!empty($postOptions)) {
            return $postOptions;
        }

        // اگر هیچ داده‌ای نیست، default استفاده کن
        return self::getDefaultOrderJourneyConfig();
    }

    public static function sanitizeOrderJourneyConfig(array $journeys): array
    {
        $defaults = self::getDefaultOrderJourneyConfig();
        $sanitized = [];

        foreach (['on-table', 'takeaway', 'delivery'] as $type) {
            $typeConfig = is_array($journeys[$type] ?? null) ? $journeys[$type] : [];
            $sanitized[$type] = [
                'name' => trim($typeConfig['name'] ?? $defaults[$type]['name']),
                'steps' => [],
            ];

            // Support new structure with payment_modes
            if (is_array($typeConfig['payment_modes'] ?? null) && count($typeConfig['payment_modes']) > 0) {
                $sanitized[$type]['payment_modes'] = [];
                foreach ($typeConfig['payment_modes'] as $modeKey => $modeCfg) {
                    $modeSteps = is_array($modeCfg['steps'] ?? null) ? $modeCfg['steps'] : [];
                    $sanitizedModeSteps = [];
                    foreach ($modeSteps as $index => $step) {
                        if (empty($step['step_key'])) continue;
                        $sanitizedModeSteps[] = [
                            'step_key' => preg_replace('/[^a-zA-Z0-9_-]/', '', trim((string) $step['step_key'])),
                            'title' => trim((string) ($step['title'] ?? '')),
                            'customer_text' => trim((string) ($step['customer_text'] ?? '')),
                            'sms_template' => trim((string) ($step['sms_template'] ?? '')),
                            'is_enabled' => !empty($step['is_enabled']),
                            'notify_on_enter' => !empty($step['notify_on_enter']),
                            'sort_order' => intval($step['sort_order'] ?? $index),
                        ];
                    }
                    usort($sanitizedModeSteps, function ($a, $b) {
                        return ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0);
                    });
                    $sanitized[$type]['payment_modes'][$modeKey] = ['steps' => $sanitizedModeSteps];
                }

                // Keep backward compatible `steps` key using 'gateway' mode if exists, otherwise first available
                if (!empty($sanitized[$type]['payment_modes']['gateway'])) {
                    $sanitized[$type]['steps'] = $sanitized[$type]['payment_modes']['gateway']['steps'];
                } else {
                    $first = reset($sanitized[$type]['payment_modes']);
                    $sanitized[$type]['steps'] = $first['steps'] ?? [];
                }

                // Ensure both logical payment modes exist and have sensible defaults
                // (use existing mode steps or fallback to the type's 'steps')
                $sanitized[$type]['payment_modes']['gateway'] = $sanitized[$type]['payment_modes']['gateway'] ?? ['steps' => $sanitized[$type]['steps']];
                $sanitized[$type]['payment_modes']['on_table'] = $sanitized[$type]['payment_modes']['on_table'] ?? ['steps' => $sanitized[$type]['steps']];
            } else {
                $steps = is_array($typeConfig['steps'] ?? null) ? $typeConfig['steps'] : [];
                foreach ($steps as $index => $step) {
                    if (empty($step['step_key'])) {
                        continue;
                    }

                    $sanitizedStep = [
                        'step_key' => preg_replace('/[^a-zA-Z0-9_-]/', '', trim((string) $step['step_key'])),
                        'title' => trim((string) ($step['title'] ?? '')),
                        'customer_text' => trim((string) ($step['customer_text'] ?? '')),
                        'sms_template' => trim((string) ($step['sms_template'] ?? '')),
                        'is_enabled' => !empty($step['is_enabled']),
                        'notify_on_enter' => !empty($step['notify_on_enter']),
                        'sort_order' => intval($step['sort_order'] ?? $index),
                    ];

                    $sanitized[$type]['steps'][] = $sanitizedStep;
                }

                usort($sanitized[$type]['steps'], function ($a, $b) {
                    return ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0);
                });

                // Ensure logical payment_modes keys exist when admin used legacy `steps`.
                $sanitized[$type]['payment_modes'] = $sanitized[$type]['payment_modes'] ?? [];
                $sanitized[$type]['payment_modes']['gateway'] = $sanitized[$type]['payment_modes']['gateway'] ?? ['steps' => $sanitized[$type]['steps']];
                $sanitized[$type]['payment_modes']['on_table'] = $sanitized[$type]['payment_modes']['on_table'] ?? ['steps' => $sanitized[$type]['steps']];
            }

            if (in_array($type, ['on-table', 'takeaway'], true) && !empty($sanitized[$type]['payment_modes']['on_table']['steps'])) {
                $sanitized[$type]['payment_modes']['on_table']['steps'] = self::ensureAwaitingPaymentStep(
                    $sanitized[$type]['payment_modes']['on_table']['steps'],
                    $type
                );
            }
        }

        return $sanitized;
    }

    /**
     * Ensure pay-at-location flows always keep the fixed awaiting_payment step.
     */
    protected static function ensureAwaitingPaymentStep(array $steps, string $type): array
    {
        $defaultAwaiting = self::defaultAwaitingPaymentStep();
        $hasAwaiting = false;

        foreach ($steps as &$step) {
            if (($step['step_key'] ?? '') !== 'awaiting_payment') {
                continue;
            }

            $hasAwaiting = true;
            $step['step_key'] = 'awaiting_payment';
            $step['title'] = trim((string) ($step['title'] ?? '')) ?: $defaultAwaiting['title'];
            $step['customer_text'] = trim((string) ($step['customer_text'] ?? '')) ?: $defaultAwaiting['customer_text'];
            $step['sms_template'] = trim((string) ($step['sms_template'] ?? '')) ?: $defaultAwaiting['sms_template'];
            $step['notify_on_enter'] = $step['notify_on_enter'] ?? $defaultAwaiting['notify_on_enter'];
            $step['is_enabled'] = $step['is_enabled'] ?? true;
        }
        unset($step);

        if (!$hasAwaiting) {
            array_unshift($steps, $defaultAwaiting);
        }

        usort($steps, function ($a, $b) {
            return ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0);
        });

        foreach ($steps as $index => &$step) {
            $step['sort_order'] = $index + 1;
        }
        unset($step);

        return $steps;
    }

    public function getOrderJourneyTypeConfig(string $type, ?string $paymentMode = null): array
    {
        $all = $this->getOrderJourneyConfig();
        $typeCfg = $all[$type] ?? $all['on-table'];

        if ($paymentMode && is_array($typeCfg['payment_modes'] ?? null) && isset($typeCfg['payment_modes'][$paymentMode])) {
            // return the payment mode specific config (only steps are stored under mode)
            return array_merge($typeCfg, ['steps' => $typeCfg['payment_modes'][$paymentMode]['steps'] ?? []]);
        }

        return $typeCfg;
    }

    public function getOrderJourneySteps(string $type, ?string $paymentMode = null): array
    {
        $config = $this->getOrderJourneyTypeConfig($type, $paymentMode);
        $steps = is_array($config['steps'] ?? null) ? $config['steps'] : [];
        $filtered = array_filter($steps, function ($step) {
            return ($step['is_enabled'] ?? true) === true;
        });

        usort($filtered, function ($a, $b) {
            return ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0);
        });

        return array_values($filtered);
    }

    public function getOrderJourneyStep(string $type, string $stepKey, ?string $paymentMode = null): ?array
    {
        foreach ($this->getOrderJourneySteps($type, $paymentMode) as $step) {
            if (($step['step_key'] ?? '') === $stepKey) {
                return $step;
            }
        }

        return null;
    }

    public function getOrderJourneyStepKeys(string $type, ?string $paymentMode = null): array
    {
        return array_map(function ($step) {
            return $step['step_key'] ?? '';
        }, $this->getOrderJourneySteps($type, $paymentMode));
    }

    public function getOrderJourneyFinalStep(string $type, ?string $paymentMode = null): ?string
    {
        $steps = $this->getOrderJourneySteps($type, $paymentMode);
        $last = end($steps);
        return $last['step_key'] ?? null;
    }

    /**
     * All journey final step keys configured for this restaurant (used to split active vs history).
     *
     * @return array<int, string>
     */
    public function getOrderJourneyCompletedStatusKeys(): array
    {
        $keys = ['cancelled'];
        foreach (['on-table', 'takeaway', 'delivery'] as $type) {
            foreach ([null, 'gateway', 'on_table'] as $paymentMode) {
                $final = $this->getOrderJourneyFinalStep($type, $paymentMode);
                if ($final) {
                    $keys[] = $final;
                }
            }
        }

        return array_values(array_unique($keys));
    }

    public function getOrderJourneyStepTitle(string $type, string $stepKey, ?string $paymentMode = null): string
    {
        $step = $this->getOrderJourneyStep($type, $stepKey, $paymentMode);
        return $step['title'] ?? $stepKey;
    }

    public function getOrderJourneyStepCustomerText(string $type, string $stepKey, ?string $paymentMode = null): string
    {
        $step = $this->getOrderJourneyStep($type, $stepKey, $paymentMode);
        return $step['customer_text'] ?? '';
    }

    public function getOrderJourneyStepSmsTemplate(string $type, string $stepKey, ?string $paymentMode = null): string
    {
        $step = $this->getOrderJourneyStep($type, $stepKey, $paymentMode);
        return $step['sms_template'] ?? '';
    }

    public function shouldNotifyOnOrderJourneyStep(string $type, string $stepKey, ?string $paymentMode = null): bool
    {
        $step = $this->getOrderJourneyStep($type, $stepKey, $paymentMode);
        return ($step['notify_on_enter'] ?? false) === true;
    }

    /**
     * Bootstrap the model and its traits.
     *
     * @return void
     */
    public static function boot()
    {
        parent::boot();

        self::deleting(function ($restaurant) {
            /* Delete the related images before deleting the post */

            if (!empty($restaurant->cover_image) && $restaurant->cover_image != 'default.png') {
                remove_file('storage/restaurant/cover/'.$restaurant->cover_image);
            }
            if (!empty($restaurant->main_image) && $restaurant->main_image != 'default.png') {
                remove_file('storage/restaurant/logo/'.$restaurant->main_image);
            }

            /* Delete categories */
            $restaurant->menu_categories->each(function ($item) {
                $item->delete();
            });

            /* Delete image menus */
            $restaurant->image_menus->each(function ($item) {
                $item->delete();
            });
        });
    }
}
