<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ingredient extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'quantity',
        'minimum_quantity',
        'unit',
        'post_id',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'quantity' => 'float',
        'minimum_quantity' => 'float',
    ];

    /**
     * مجموعه مرتبط با این ماده اولیه
     */
    public function post()
    {
        return $this->belongsTo(Post::class);
    }

    /**
     * محصولات منو که از این ماده اولیه استفاده می‌کنند
     */
    public function menuItems()
    {
        return $this->belongsToMany(Menu::class, 'menu_ingredients')
            ->withPivot('quantity_used')
            ->withTimestamps();
    }

    /**
     * بررسی اینکه آیا موجودی کافی است
     */
    public function hasEnoughStock($required)
    {
        return $this->quantity >= $required;
    }

    /**
     * کاهش موجودی
     */
    public function reduceStock($amount)
    {
        if ($this->quantity >= $amount) {
            $this->quantity -= $amount;
            $this->save();
            return true;
        }
        return false;
    }

    /**
     * افزایش موجودی
     */
    public function addStock($amount)
    {
        $this->quantity += $amount;
        $this->save();
        return true;
    }

    /**
     * آیا نیاز به شارژ مجدد دارد؟
     */
    public function needsRestock()
    {
        return $this->quantity <= $this->minimum_quantity;
    }

    /**
     * Calculate how many menu items can be created with current stock
     *
     * @param float $quantityPerItem Amount of this ingredient used per menu item
     * @return int Maximum number of menu items that can be created
     */
    public function maxMenuItems($quantityPerItem)
    {
        if ($quantityPerItem <= 0) {
            return 0;
        }

        return floor($this->quantity / $quantityPerItem);
    }

    /**
     * Convert quantity to a different unit
     *
     * @param float $quantity The quantity to convert
     * @param string $fromUnit The original unit
     * @param string $toUnit The target unit
     * @return float|null Converted quantity or null if conversion not possible
     */
    public static function convertUnit($quantity, $fromUnit, $toUnit)
    {
        // If units are the same, no conversion needed
        if ($fromUnit === $toUnit) {
            return $quantity;
        }

        // Define conversion factors
        $conversionTable = [
            // Weight conversions
            'g' => [
                'kg' => 0.001,
            ],
            'kg' => [
                'g' => 1000,
            ],
            // Volume conversions
            'ml' => [
                'L' => 0.001,
                'tbsp' => 0.06667, // approximate
                'tsp' => 0.2,      // approximate
            ],
            'L' => [
                'ml' => 1000,
                'tbsp' => 66.67,   // approximate
                'tsp' => 200,      // approximate
            ],
            'tbsp' => [
                'ml' => 15,        // approximate
                'L' => 0.015,      // approximate
                'tsp' => 3,        // approximate
            ],
            'tsp' => [
                'ml' => 5,         // approximate
                'L' => 0.005,      // approximate
                'tbsp' => 0.33333, // approximate
            ],
        ];

        // Check if conversion is available
        if (isset($conversionTable[$fromUnit][$toUnit])) {
            return $quantity * $conversionTable[$fromUnit][$toUnit];
        }

        // Conversion not available
        return null;
    }
}
