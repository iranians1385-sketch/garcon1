<?php

namespace App\Http\Controllers\People;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\MenuCategory;
use App\Models\Post;
use App\Services\People\AssistAccessService;
use App\Services\People\AssistPermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AssistMenuController extends Controller
{
    public function __construct(
        private AssistPermissions $permissions,
        private AssistAccessService $access
    ) {
    }

    public function storeCategory(Request $request, Post $restaurant)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        $category = DB::transaction(function () use ($request, $restaurant, $data) {
            $category = MenuCategory::create([
                'restaurant_id' => $restaurant->id,
                'name' => $data['name'],
                'position' => (int) MenuCategory::where('restaurant_id', $restaurant->id)->max('position') + 1,
            ]);

            $this->audit($request, 'assist.menu.category.created', 'assist.menu.category.manage', MenuCategory::class, $category->id, [
                'name' => $category->name,
            ]);

            return $category;
        });

        return back()->with('success', 'دسته‌بندی تازه به منو اضافه شد.');
    }

    public function updateCategory(Request $request, Post $restaurant, MenuCategory $category)
    {
        $this->permissions->assertTenant($category, $restaurant);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        DB::transaction(function () use ($request, $category, $data) {
            $category->forceFill([
                'name' => $data['name'],
            ])->save();

            $this->audit($request, 'assist.menu.category.updated', 'assist.menu.category.manage', MenuCategory::class, $category->id, [
                'name' => $category->name,
            ]);
        });

        return back()->with('success', 'دسته‌بندی به‌روز شد.');
    }

    public function storeItem(Request $request, Post $restaurant)
    {
        $data = $request->validate([
            'category_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'numeric', 'min:0'],
            'active' => ['nullable', 'boolean'],
            'suggested' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
        ]);

        $category = MenuCategory::findOrFail($data['category_id']);
        $this->permissions->assertTenant($category, $restaurant);

        $this->assertImagePermission($request);
        $image = $this->storeImage($request);

        DB::transaction(function () use ($request, $restaurant, $data, $image) {
            $item = Menu::create([
                'restaurant_id' => $restaurant->id,
                'post_id' => $restaurant->id,
                'category_id' => $data['category_id'],
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'price' => $data['price'],
                'type' => 'veg',
                'active' => ($data['active'] ?? true) ? '1' : '0',
                'suggested' => (bool) ($data['suggested'] ?? false),
                'image' => $image,
                'position' => (int) Menu::where('category_id', $data['category_id'])->max('position') + 1,
            ]);

            $this->audit($request, 'assist.menu.item.created', 'assist.menu.item.manage', Menu::class, $item->id, [
                'name' => $item->name,
                'price' => (float) $item->price,
                'image_changed' => $image !== null,
            ]);
        });

        return back()->with('success', 'آیتم تازه به منو اضافه شد. 🍽️');
    }

    public function updateItem(Request $request, Post $restaurant, Menu $item)
    {
        $this->permissions->assertTenant($item, $restaurant);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'numeric', 'min:0'],
            'active' => ['nullable', 'boolean'],
            'suggested' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
        ]);

        $this->assertImagePermission($request);
        $image = $this->storeImage($request) ?? $item->image;
        $imageChanged = $image !== $item->image;

        DB::transaction(function () use ($request, $item, $data, $image, $imageChanged) {
            $before = ['name' => $item->name, 'price' => (float) $item->price, 'active' => (string) $item->active];

            $item->forceFill([
                'name' => $data['name'],
                'description' => $data['description'] ?? $item->description,
                'price' => $data['price'],
                'active' => array_key_exists('active', $data) ? ($data['active'] ? '1' : '0') : $item->active,
                'suggested' => array_key_exists('suggested', $data) ? (bool) $data['suggested'] : $item->suggested,
                'image' => $image,
            ])->save();

            $this->audit($request, 'assist.menu.item.updated', 'assist.menu.item.manage', Menu::class, $item->id, [
                'before' => $before,
                'after' => ['name' => $item->name, 'price' => (float) $item->price, 'active' => (string) $item->active],
                'image_changed' => $imageChanged,
            ]);
        });

        return back()->with('success', 'آیتم منو به‌روز شد.');
    }

    /**
     * Menu images have their own registry permission
     * (assist.menu.image.manage). The item routes are gated on
     * assist.menu.item.manage, so an uploaded image needs this extra
     * check — before the file is stored — and a denied attempt is
     * audited exactly like a middleware denial.
     */
    private function assertImagePermission(Request $request): void
    {
        if (!$request->hasFile('image')) {
            return;
        }

        $grant = $request->attributes->get('assist_grant');

        if ($grant && $this->permissions->grantHas($grant, 'assist.menu.image.manage')) {
            return;
        }

        $this->access->audit(
            $request,
            $request->attributes->get('assist_session'),
            $grant,
            'assist.access.denied',
            'assist.menu.image.manage',
            ['path' => $request->path()]
        );

        abort(403, 'تغییر تصویر منو در محدوده دسترسی Assist تو نیست.');
    }

    private function storeImage(Request $request): ?string
    {
        if (!$request->hasFile('image')) {
            return null;
        }

        return function_exists('image_upload')
            ? image_upload($request->file('image'), 'storage/menu/', 'max:1600')
            : basename($request->file('image')->store('menu', 'public'));
    }

    private function audit(Request $request, string $action, string $permission, string $entityType, int $entityId, array $metadata): void
    {
        $this->access->audit(
            $request,
            $request->attributes->get('assist_session'),
            $request->attributes->get('assist_grant'),
            $action,
            $permission,
            $metadata,
            $entityType,
            $entityId
        );
    }
}
