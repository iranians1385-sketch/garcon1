<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\Menu;
use App\Services\Venue\VenueBusinessTypeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Schema;

class MenuController extends Controller
{
    /**
     * Menu `active` is ENUM('0','1'). Comparing with integer 1 matches the first
     * enum index ('0' = unavailable), so only the string '1' is safe.
     */
    private function scopeActive($query)
    {
        return $query->where('active', '1');
    }

    /**
     * Get restaurant menu data with all related items
     *
     * @param string $slug
     * @return JsonResponse
     */
    public function getMenuData($slug): JsonResponse
    {
        try {
            $post = Post::where('slug', $slug)->first();

            if (!$post || $post->user->status != 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'رستوران یافت نشد'
                ], 404);
            }

            $plan = $post->user->plan();
            if (!$plan->status) {
                return response()->json([
                    'success' => false,
                    'message' => 'رستوران فعال نیست'
                ], 403);
            }

            $postOptions = post_options($post->id);
            $businessTypeService = app(VenueBusinessTypeService::class);
            $menuProfile = $businessTypeService->menuManagementProfile($post);
            
            // Get menu categories with active items
            $categoriesQuery = $post->menu_categories();
            if (Schema::hasColumn('menu_categories', 'active')) {
                $this->scopeActive($categoriesQuery);
            } elseif (Schema::hasColumn('qr_menu_categories', 'active')) {
                $this->scopeActive($categoriesQuery);
            }

            $categories = $categoriesQuery
                ->orderBy('position')
                ->get()
                ->values()
                ->map(function ($category, $index) use ($plan) {
                    if ($plan->settings->category_limit != '999' && $index >= (int) $plan->settings->category_limit) {
                        return null;
                    }

                    $subcategoriesQuery = $category->subcategories();
                    if (Schema::hasColumn('menu_categories', 'active')) {
                        $this->scopeActive($subcategoriesQuery);
                    } elseif (Schema::hasColumn('qr_menu_categories', 'active')) {
                        $this->scopeActive($subcategoriesQuery);
                    }

                    return [
                        'id' => $category->id,
                        'name' => $category->name,
                        'image' => asset('storage/menu/' . $category->image),
                        'subcategories' => $subcategoriesQuery
                            ->orderBy('position')
                            ->get()
                            ->map(fn($sub) => [
                                'id' => $sub->id,
                                'name' => $sub->name,
                                'image' => !empty($sub->image) && $sub->image !== 'default.png'
                                    ? asset('storage/menu/' . $sub->image)
                                    : null,
                                'menus' => $this->formatMenuItems(
                                    $this->scopeActive($sub->menus())->orderBy('position')->get()
                                ),
                            ])
                            ->toArray(),
                        'menus' => $this->formatMenuItems(
                            $this->scopeActive($category->menus())->orderBy('position')->get()
                        ),
                    ];
                })
                ->filter()
                ->values();

            // For simple mode (hidden single counter), expose subcategories as top-level
            // so the customer sees the same flat categories as the owner.
            $skipDashboard = (bool) ($menuProfile['customer_skip_dashboard'] ?? false);
            if ($skipDashboard && $categories->count() === 1) {
                $root = $categories->first();
                $subs = collect($root['subcategories'] ?? []);
                if ($subs->isNotEmpty()) {
                    $flattened = $subs->map(fn ($sub) => [
                        'id' => $sub['id'],
                        'name' => $sub['name'],
                        'image' => $sub['image'] ?? asset('storage/menu/default.png'),
                        'subcategories' => [],
                        'menus' => $sub['menus'] ?? [],
                    ]);

                    if (!empty($root['menus'])) {
                        $flattened = collect([[
                            'id' => $root['id'],
                            'name' => $root['name'],
                            'image' => $root['image'],
                            'subcategories' => [],
                            'menus' => $root['menus'],
                        ]])->concat($flattened);
                    }

                    $categories = $flattened->values();
                    $skipDashboard = $categories->count() <= 1;
                }
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'restaurant' => [
                        'id' => $post->id,
                        'slug' => $post->slug,
                        'title' => $post->title,
                        'subTitle' => $post->sub_title,
                        'mainImage' => $this->restaurantMediaUrl('logo', $post->main_image),
                        'coverImage' => $this->restaurantMediaUrl('cover', $post->cover_image),
                        'timing' => $post->timing,
                        'address' => $post->address,
                        'phone' => $post->phone,
                    ],
                    'categories' => $categories,
                    'plan' => [
                        'allow_ordering' => (bool)$plan->settings->allow_ordering,
                        'allow_on_table' => (bool) ($postOptions->restaurant_on_table_order ?? false),
                        'allow_takeaway' => (bool) ($postOptions->restaurant_takeaway_order ?? false),
                        'allow_delivery' => (bool) ($postOptions->restaurant_delivery_order ?? false),
                        'allow_payment' => config('settings.admin_allow_online_payment')
                            ? (bool) ($postOptions->restaurant_online_payment ?? false)
                            : false,
                        'delivery_charge' => $postOptions->restaurant_delivery_charge ?? 0,
                    ],
                    'currency' => [
                        'sign' => $postOptions->currency_sign ?? 'ت',
                        'code' => $postOptions->currency_code ?? 'IRT',
                        'position' => $postOptions->currency_pos ?? 1,
                    ],
                    'menu_profile' => [
                        'business_type' => $menuProfile['business_type'] ?? null,
                        'is_classified' => (bool) ($menuProfile['is_classified'] ?? false),
                        'mode' => $menuProfile['mode'] ?? 'legacy',
                        'customer_dashboard_label' => $menuProfile['customer_dashboard_label'] ?? 'دسته‌بندی',
                        'customer_skip_dashboard' => $skipDashboard,
                    ],
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'خطا در دریافت داده‌ها',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Format menu items with variants and extras
     *
     * @param $menus
     * @return array
     */
    private function formatMenuItems($menus): array
    {
        return $menus->map(function ($menu) {
            $image = $menu->image && $menu->image !== 'default.png'
                ? asset('storage/menu/' . $menu->image)
                : null;

            $menu->loadMissing(['extraGroups', 'extras']);

            $extraGroups = $this->scopeActive($menu->extraGroups())
                ->orderBy('position')
                ->get()
                ->map(fn ($group) => [
                    'id' => $group->id,
                    'title' => $group->title,
                ])
                ->toArray();

            return [
                'id' => $menu->id,
                'name' => $menu->name,
                'description' => $menu->description,
                'price' => (float) $menu->price,
                'variant_pricing_mode' => $menu->variant_pricing_mode,
                'suggested' => (string) $menu->suggested === '1',
                'suggestion_title' => $menu->suggestion_title,
                'image' => $image,
                'variants' => [],
                'extra_groups' => $extraGroups,
                'extras' => $this->scopeActive($menu->extras())
                    ->orderBy('position')
                    ->get()
                    ->map(fn($extra) => [
                        'id' => $extra->id,
                        'name' => $extra->title,
                        'title' => $extra->title,
                        'price' => (float) $extra->price,
                        'extra_group_id' => $extra->extra_group_id ? (int) $extra->extra_group_id : null,
                    ])
                    ->toArray(),
            ];
        })->toArray();
    }

    /**
     * Public URL for restaurant logo/cover when the file exists on disk.
     * Avoids emitting /garcon/storage/... 404s for missing hashed uploads.
     */
    private function restaurantMediaUrl(string $kind, ?string $filename): ?string
    {
        $filename = trim((string) $filename);
        if ($filename === '' || $filename === 'default.png') {
            return null;
        }

        $relative = 'storage/restaurant/' . $kind . '/' . $filename;
        $absolute = public_path($relative);
        if (! is_file($absolute)) {
            return null;
        }

        return asset($relative);
    }
}
