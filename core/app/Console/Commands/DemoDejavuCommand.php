<?php

namespace App\Console\Commands;

use App\Models\Menu;
use App\Models\MenuCategory;
use App\Models\Post;
use App\Models\PostOption;
use App\Models\RestaurantTable;
use App\Models\SeatingZone;
use App\Models\User;
use App\Models\UserOption;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DemoDejavuCommand extends Command
{
    protected $signature = 'demo:dejavu
                            {--user=1 : Owner user ID}
                            {--slug=dejavuocafe : Restaurant slug}
                            {--fresh : Wipe existing menu/tables for this restaurant before seeding}
                            {--assign-waiter= : Optional waiter user ID to assign via user_ids}
                            {--keep-plan : Do not promote free-plan owner to trial for unlimited categories}';

    protected $description = 'Create/update the Dejavu premium demo restaurant (private theme + menu + seating)';

    private const PRIVATE_TEMPLATE = 'dejavu';
    private const PRIVATE_TEMPLATE_OPTION = 'allowed_private_templates';

    public function handle(): int
    {
        $userId = (int) $this->option('user');
        $slug = (string) $this->option('slug');
        $owner = User::query()->find($userId);

        if (!$owner) {
            $this->error("User #{$userId} not found.");

            return self::FAILURE;
        }

        if (!$this->option('keep-plan') && !is_numeric($owner->group_id) && $owner->group_id !== 'trial') {
            $owner->group_id = 'trial';
            $owner->save();
            $this->warn('Owner was on free plan — switched to trial (999 category/menu limit) for a complete demo. Use --keep-plan to skip.');
        }

        if (!$owner->plan() || !$owner->plan()->status) {
            $this->warn("Owner #{$userId} has no active plan; public menu API may return 403.");
        }

        $post = DB::transaction(function () use ($owner, $slug, $userId) {
            $this->grantPrivateTheme($userId);

            $post = Post::query()->where('slug', $slug)->first();
            if (!$post) {
                $post = Post::create([
                    'user_id' => $owner->id,
                    'slug' => $slug,
                    'color' => '#c9a045',
                    'title' => 'کافه فست‌فود دژاوو',
                    'sub_title' => '',
                    'description' => 'دموی کامل منوی دیجیتال، سفارش روی میز و فراخوان گارسون برای کافه دژاوو.',
                    'timing' => '۱۰:۰۰ تا ۲۴:۰۰',
                    'address' => 'تهران',
                    'phone' => '',
                    'main_image' => 'default.png',
                    'cover_image' => 'default.png',
                ]);
                $this->info("Created restaurant #{$post->id} ({$slug}).");
            } else {
                $post->fill([
                    'user_id' => $owner->id,
                    'color' => '#c9a045',
                    'title' => 'کافه فست‌فود دژاوو',
                    'sub_title' => '',
                    'description' => 'دموی کامل منوی دیجیتال، سفارش روی میز و فراخوان گارسون برای کافه دژاوو.',
                    'timing' => '۱۰:۰۰ تا ۲۴:۰۰',
                ]);
                $post->save();
                $this->info("Updated restaurant #{$post->id} ({$slug}).");
            }

            $this->syncOptions($post);
            $this->assignWaiter($post);

            if ($this->option('fresh') || $post->menu_categories()->count() === 0) {
                $this->seedMenu($post);
            } else {
                $this->line('Menu already present — use --fresh to rebuild categories/items.');
            }

            if ($this->option('fresh') || !$post->seatingZones()->exists()) {
                $this->seedSeating($post);
            } else {
                $this->line('Seating already present — use --fresh to rebuild zones/tables.');
            }

            return $post->fresh();
        });

        $menuUrl = url('/'.$post->slug);
        $garconUrl = url('/garcon/'.$post->id);

        $this->newLine();
        $this->info('Dejavu demo ready.');
        $this->table(
            ['Key', 'Value'],
            [
                ['Restaurant ID', $post->id],
                ['Slug', $post->slug],
                ['Owner', "{$owner->name} (#{$owner->id})"],
                ['Template', self::PRIVATE_TEMPLATE],
                ['Public menu', $menuUrl],
                ['Garcon floor', $garconUrl],
                ['Sample table QR', $menuUrl.'?table=1'],
            ]
        );
        $this->comment('Prices are demo placeholders — update after the sales visit if needed.');

        return self::SUCCESS;
    }

    private function grantPrivateTheme(int $userId): void
    {
        $raw = UserOption::getUserOption($userId, self::PRIVATE_TEMPLATE_OPTION, '[]');
        $list = is_string($raw) ? (json_decode($raw, true) ?: []) : (is_array($raw) ? $raw : []);
        if (!is_array($list)) {
            $list = [];
        }
        $list = array_values(array_unique(array_merge($list, [self::PRIVATE_TEMPLATE])));
        UserOption::updateUserOption($userId, self::PRIVATE_TEMPLATE_OPTION, json_encode($list));
        $this->line('Granted private template "dejavu" to user #'.$userId);
    }

    private function syncOptions(Post $post): void
    {
        $options = [
            'restaurant_template' => self::PRIVATE_TEMPLATE,
            'allow_call_waiter' => '1',
            'allow_seating_control' => '1',
            'restaurant_on_table_order' => '1',
            'restaurant_takeaway_order' => '1',
            'restaurant_delivery_order' => '0',
            'restaurant_online_payment' => '0',
            'restaurant_send_order_notification' => '1',
        ];

        foreach ($options as $key => $value) {
            PostOption::updatePostOption($post->id, $key, $value);
        }

        apply_iranian_restaurant_defaults($post->id);
    }

    private function assignWaiter(Post $post): void
    {
        $waiterId = $this->option('assign-waiter');
        if ($waiterId === null || $waiterId === '') {
            return;
        }

        $waiterId = (int) $waiterId;
        $waiter = User::query()->find($waiterId);
        if (!$waiter) {
            $this->warn("Waiter user #{$waiterId} not found — skipped assignment.");

            return;
        }

        $ids = json_decode($post->user_ids ?? '[]', true);
        if (!is_array($ids)) {
            $ids = [];
        }
        $ids = array_values(array_unique(array_map('intval', array_merge($ids, [$waiterId]))));
        $post->user_ids = json_encode($ids);
        $post->save();
        $this->line("Assigned waiter #{$waiterId} to restaurant user_ids.");
    }

    private function seedMenu(Post $post): void
    {
        if ($this->option('fresh')) {
            Menu::query()->where('restaurant_id', $post->id)->delete();
            // Children first, then roots (DB FK may cascade; this keeps Eloquent order clear).
            MenuCategory::query()
                ->where('restaurant_id', $post->id)
                ->whereNotNull('parent')
                ->delete();
            MenuCategory::query()
                ->where('restaurant_id', $post->id)
                ->whereNull('parent')
                ->delete();
        }

        $catalog = require database_path('data/dejavu_menu.php');
        $position = 0;
        $itemCount = 0;

        foreach ($catalog as $categoryData) {
            $position++;
            $category = MenuCategory::create([
                'restaurant_id' => $post->id,
                'name' => $categoryData['name'],
                'parent' => null,
                'position' => $position,
                'image' => 'default.png',
            ]);

            if (!empty($categoryData['children']) && is_array($categoryData['children'])) {
                $childPos = 0;
                foreach ($categoryData['children'] as $childData) {
                    $childPos++;
                    $child = MenuCategory::create([
                        'restaurant_id' => $post->id,
                        'name' => $childData['name'],
                        'parent' => $category->id,
                        'position' => $childPos,
                        'image' => 'default.png',
                    ]);
                    $itemCount += $this->seedItems($post, $child, $childData['items'] ?? []);
                }
                continue;
            }

            $itemCount += $this->seedItems($post, $category, $categoryData['items'] ?? []);
        }

        $this->info("Seeded menu: {$position} categories, {$itemCount} items.");
    }

    private function seedItems(Post $post, MenuCategory $category, array $items): int
    {
        $count = 0;
        foreach ($items as $index => $item) {
            Menu::create([
                'category_id' => $category->id,
                'restaurant_id' => $post->id,
                'post_id' => $post->id,
                'name' => $item['name'],
                'description' => $item['description'] ?? '',
                'price' => (string) ($item['price'] ?? 0),
                'image' => 'default.png',
                'type' => 'nonveg',
                'allergies' => '',
                'active' => '1',
                'position' => $index + 1,
                'suggested' => '0',
            ]);
            $count++;
        }

        return $count;
    }

    private function seedSeating(Post $post): void
    {
        if ($this->option('fresh')) {
            RestaurantTable::query()->where('restaurant_id', $post->id)->delete();
            SeatingZone::query()->where('restaurant_id', $post->id)->delete();
        }

        $zone = SeatingZone::create([
            'restaurant_id' => $post->id,
            'name' => 'سالن اصلی',
            'tracks_occupancy' => true,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        foreach ([1, 2, 3, 4, 5, 6] as $number) {
            RestaurantTable::create([
                'restaurant_id' => $post->id,
                'zone_id' => $zone->id,
                'code' => (string) $number,
                'capacity' => $number <= 2 ? 2 : 4,
                'occupancy_mode' => RestaurantTable::MODE_EXCLUSIVE,
                'is_active' => true,
                'sort_order' => $number,
            ]);
        }

        $this->info('Seeded seating: 1 zone, 6 tables.');
    }
}
