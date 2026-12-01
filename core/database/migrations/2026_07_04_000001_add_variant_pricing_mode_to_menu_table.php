<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('menu') && !Schema::hasColumn('menu', 'variant_pricing_mode')) {
            Schema::table('menu', function (Blueprint $table) {
                $table->string('variant_pricing_mode', 20)->nullable()->after('price');
            });
        }

        if (!Schema::hasTable('menu') || !Schema::hasColumn('menu', 'variant_pricing_mode')) {
            return;
        }

        $menusWithGroups = DB::table('menu_variant_options')
            ->select('menu_id', DB::raw('COUNT(*) as group_count'))
            ->groupBy('menu_id')
            ->get()
            ->keyBy('menu_id');

        DB::table('menu')->orderBy('id')->chunkById(200, function ($menus) use ($menusWithGroups) {
            foreach ($menus as $menu) {
                if (!empty($menu->variant_pricing_mode)) {
                    continue;
                }

                $groupCount = (int) ($menusWithGroups[$menu->id]->group_count ?? 0);
                $mode = 'single';

                if ($groupCount >= 2) {
                    $activeGroupIds = DB::table('menu_variant_options')
                        ->where('menu_id', $menu->id)
                        ->where('active', 1)
                        ->pluck('id')
                        ->map(fn ($id) => (string) $id)
                        ->all();

                    $expectedCount = count($activeGroupIds);
                    $hasCompleteCombo = false;

                    if ($expectedCount >= 2) {
                        $variants = DB::table('menu_variants')
                            ->where('menu_id', $menu->id)
                            ->get();

                        foreach ($variants as $variant) {
                            $options = json_decode($variant->options, true) ?: [];
                            if (count($options) !== $expectedCount) {
                                continue;
                            }
                            $valid = true;
                            foreach (array_keys($options) as $groupId) {
                                if (!in_array((string) $groupId, $activeGroupIds, true)) {
                                    $valid = false;
                                    break;
                                }
                            }
                            if ($valid) {
                                $hasCompleteCombo = true;
                                break;
                            }
                        }
                    }

                    $mode = 'combo';
                }

                DB::table('menu')->where('id', $menu->id)->update(['variant_pricing_mode' => $mode]);
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('menu') && Schema::hasColumn('menu', 'variant_pricing_mode')) {
            Schema::table('menu', function (Blueprint $table) {
                $table->dropColumn('variant_pricing_mode');
            });
        }
    }
};
