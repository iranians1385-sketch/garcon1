<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    use HasFactory;

    public $table = 'menu';
    public $timestamps = false;

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array<string>|bool
     */
    protected $guarded = [];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'translations' => 'object',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'name',
        'description',
        'restaurant_id',
        'allergies',
        'position',
        'translations',
        'price',
        'type',
        'image',
        'active',
        'suggested',
        'category_id',
        'post_id',
        'suggestion_title',
        'track_inventory',
        'stock_quantity',
        'disable_when_out_of_stock',
        'restock_alert_quantity',
        'variant_pricing_mode',
    ];

    /**
     * Get post_id attribute - if not set, return restaurant_id
     *
     * @return mixed
     */
    public function getPostIdAttribute($value)
    {
        // If post_id is null or not set, return restaurant_id
        return $value ?? $this->restaurant_id;
    }

    /**
     * Set post_id and also sync to restaurant_id
     *
     * @param mixed $value
     * @return void
     */
    public function setPostIdAttribute($value)
    {
        $this->attributes['post_id'] = $value;
        // Also set restaurant_id to keep values in sync
        $this->attributes['restaurant_id'] = $value;
    }

    /**
     * Override the name attribute
     *
     * @param $value
     * @return mixed
     */
    public function getNameAttribute($value)
    {
        if (!empty($_COOKIE['Quick_user_lang_code'])
            && !empty($this->translations->{$_COOKIE['Quick_user_lang_code']}->title)) {
            return $this->translations->{$_COOKIE['Quick_user_lang_code']}->title;
        } else {
            return $value;
        }
    }

    /**
     * Override the description attribute
     *
     * @param $value
     * @return mixed
     */
    public function getDescriptionAttribute($value)
    {
        if (!empty($_COOKIE['Quick_user_lang_code'])
            && !empty($this->translations->{$_COOKIE['Quick_user_lang_code']}->description)) {
            return $this->translations->{$_COOKIE['Quick_user_lang_code']}->description;
        } else {
            return $value;
        }
    }

    /**
     * Relationships
     */
    public function variantOptions()
    {
        return $this->hasMany(MenuVariantOption::class)->orderBy('position');
    }

    public function variants()
    {
        return $this->hasMany(MenuVariant::class)->orderBy('position');
    }

    /**
     * Resolve the unit price for a selected variant.
     * Variant price is an additive delta over the product base price;
     * 0 (or less) means nothing is added.
     */
    public function resolveVariantUnitPrice(?MenuVariant $variant = null): float
    {
        $basePrice = (float) ($this->price ?? 0);

        if (!$variant) {
            return $basePrice;
        }

        return $basePrice + max(0, (float) $variant->price);
    }

    /**
     * Rebuild additive (base + option deltas) unit price from a stored variant_title.
     * Returns null when the title cannot be matched to active option groups.
     */
    public function resolveAdditiveUnitPriceFromTitle(?string $variantTitle): ?float
    {
        $title = trim((string) $variantTitle);
        if ($title === '') {
            return null;
        }

        $this->loadMissing(['variantOptions', 'variants']);
        $groups = $this->variantOptions->where('active', true)->sortBy([
            ['position', 'asc'],
            ['id', 'asc'],
        ])->values();

        if ($groups->count() < 2) {
            return null;
        }

        $parts = preg_split('/\s*[،,]\s*/u', $title) ?: [];
        $remaining = [];
        foreach ($parts as $part) {
            $label = trim((string) $part);
            if ($label !== '') {
                $remaining[] = $label;
            }
        }

        if ($remaining === []) {
            return null;
        }

        $basePrice = (float) ($this->price ?? 0);
        $price = $basePrice;
        $matchedGroups = 0;

        foreach ($groups as $group) {
            $options = array_values((array) ($group->options ?? []));
            $deltas = $this->effectiveOptionPriceDeltas($group);

            $matchedIndex = null;
            foreach ($options as $index => $optionLabel) {
                $optionLabel = trim((string) $optionLabel);
                if ($optionLabel === '') {
                    continue;
                }

                $pos = array_search($optionLabel, $remaining, true);
                if ($pos === false) {
                    continue;
                }

                $matchedIndex = (int) $index;
                unset($remaining[$pos]);
                $remaining = array_values($remaining);
                break;
            }

            if ($matchedIndex === null) {
                continue;
            }

            $matchedGroups++;
            $price += (float) ($deltas[$matchedIndex] ?? 0);
        }

        return $matchedGroups > 0 ? $price : null;
    }

    /**
     * Per-option additive deltas: prefer option_prices; otherwise derive from
     * single-group MenuVariant rows (prices stored as deltas over base).
     *
     * @return array<int, float>
     */
    public function effectiveOptionPriceDeltas(MenuVariantOption $group): array
    {
        $stored = array_values((array) ($group->option_prices ?? []));
        $hasNonZero = false;
        foreach ($stored as $value) {
            if ($value !== null && $value !== '' && (float) $value !== 0.0) {
                $hasNonZero = true;
                break;
            }
        }

        if ($hasNonZero) {
            return array_map(static fn ($value) => (float) ($value ?? 0), $stored);
        }

        $this->loadMissing('variants');
        $options = array_values((array) ($group->options ?? []));
        $count = count($options);
        if ($count === 0 || !$group->id) {
            return array_map(static fn ($value) => (float) ($value ?? 0), $stored);
        }

        $derived = [];
        $found = false;

        for ($index = 0; $index < $count; $index++) {
            $variant = $this->variants->first(function (MenuVariant $row) use ($group, $index) {
                $opts = (array) ($row->options ?? []);
                $keys = array_keys($opts);

                return count($keys) === 1
                    && (string) $keys[0] === (string) $group->id
                    && (string) $opts[$keys[0]] === (string) $index;
            });

            if (!$variant) {
                $derived[$index] = (float) ($stored[$index] ?? 0);

                continue;
            }

            $found = true;
            $derived[$index] = max(0, (float) $variant->price);
        }

        return $found ? $derived : array_map(static fn ($value) => (float) ($value ?? 0), $stored);
    }

    public function extras()
    {
        return $this->hasMany(MenuExtra::class)->orderBy('position');
    }

    public function extraGroups()
    {
        return $this->hasMany(MenuExtraGroup::class)->orderBy('position');
    }

    public function category()
    {
        return $this->belongsTo(MenuCategory::class, 'category_id');
    }

    /**
     * Bootstrap the model and its traits.
     *
     * @return void
     */
    public static function boot()
    {
        parent::boot();

        self::deleting(function ($menu) {
            /* Delete the related images before deleting the post */

            if (!empty($menu->image) && $menu->image != 'default.png') {
                remove_file('storage/menu/'.$menu->image);
            }
        });
    }

    /**
     * مواد اولیه مورد استفاده در این محصول
     */
    public function ingredients()
    {
        return $this->belongsToMany(Ingredient::class, 'menu_ingredients')
            ->withPivot('quantity_used')
            ->withTimestamps();
    }

    /**
     * بررسی موجودی برای یک محصول
     */
    public function checkInventory($quantity = 1)
    {
        // اگر پیگیری موجودی برای این محصول فعال نباشد
        if (!$this->track_inventory) {
            return true;
        }

        // اگر کنترل موجودی بر اساس تعداد محصول باشد
        if ($this->stock_quantity >= $quantity) {
            return true;
        }

        // اگر کنترل موجودی بر اساس مواد اولیه باشد
        foreach ($this->ingredients as $ingredient) {
            $requiredAmount = $ingredient->pivot->quantity_used * $quantity;
            if (!$ingredient->hasEnoughStock($requiredAmount)) {
                return false;
            }
        }

        return true;
    }

    /**
     * کاهش موجودی پس از سفارش
     */
    public function reduceInventory($quantity = 1)
    {
        // اگر پیگیری موجودی برای این محصول فعال نباشد
        if (!$this->track_inventory) {
            return true;
        }

        // کاهش موجودی محصول
        if ($this->stock_quantity >= $quantity) {
            $this->stock_quantity -= $quantity;

            // اگر موجودی تمام شد و تنظیمات غیرفعال‌سازی خودکار فعال است
            if ($this->stock_quantity <= 0 && $this->disable_when_out_of_stock) {
                $this->active = 0;
            }

            $this->save();
        }

        // کاهش موجودی مواد اولیه
        foreach ($this->ingredients as $ingredient) {
            $requiredAmount = $ingredient->pivot->quantity_used * $quantity;
            $ingredient->reduceStock($requiredAmount);
        }

        return true;
    }

    /**
     * افزایش موجودی محصول
     */
    public function addInventory($quantity = 1)
    {
        if ($this->track_inventory) {
            $this->stock_quantity += $quantity;

            // اگر محصول غیرفعال بود و موجودی اضافه شد، فعال‌سازی
            if ($this->stock_quantity > 0 && $this->active == 0 && $this->disable_when_out_of_stock) {
                $this->active = 1;
            }

            $this->save();
            return true;
        }

        return false;
    }

    /**
     * آیا موجودی این محصول کم است؟
     */
    public function isLowStock()
    {
        if ($this->track_inventory) {
            return $this->stock_quantity <= $this->restock_alert_quantity;
        }

        return false;
    }
}
