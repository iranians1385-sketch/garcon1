<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Convert absolute menu_variants.price values to additive deltas over menu.price.
     * After this, final unit price = menu.price + max(0, variant.price).
     * Rows previously coerced to the base price (price == base) become 0.
     */
    public function up(): void
    {
        if (!Schema::hasTable('menu_variants') || !Schema::hasTable('menu')) {
            return;
        }

        $variants = DB::table('menu_variants')
            ->select('menu_variants.id', 'menu_variants.price', 'menu.price as base_price')
            ->join('menu', 'menu.id', '=', 'menu_variants.menu_id')
            ->get();

        foreach ($variants as $row) {
            $old = (float) $row->price;
            $base = (float) $row->base_price;

            if ($old <= 0) {
                $delta = 0.0;
            } else {
                $delta = max(0.0, $old - $base);
            }

            if ((float) $delta === $old) {
                continue;
            }

            DB::table('menu_variants')
                ->where('id', $row->id)
                ->update(['price' => $delta]);
        }
    }

    /**
     * Reverse deltas back to absolute prices (best-effort).
     */
    public function down(): void
    {
        if (!Schema::hasTable('menu_variants') || !Schema::hasTable('menu')) {
            return;
        }

        $variants = DB::table('menu_variants')
            ->select('menu_variants.id', 'menu_variants.price', 'menu.price as base_price')
            ->join('menu', 'menu.id', '=', 'menu_variants.menu_id')
            ->get();

        foreach ($variants as $row) {
            $delta = (float) $row->price;
            $base = (float) $row->base_price;
            $absolute = $delta > 0 ? $base + $delta : $base;

            DB::table('menu_variants')
                ->where('id', $row->id)
                ->update(['price' => $absolute]);
        }
    }
};
