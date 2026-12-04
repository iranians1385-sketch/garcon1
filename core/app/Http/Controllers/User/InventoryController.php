<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\AssistGrant;
use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\Post;
use App\Services\People\AssistAccessService;
use App\Services\People\AssistPermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class InventoryController extends Controller
{
    private function userCanAccessRestaurant(Post $restaurant, string|array $permissions): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }

        if ($user->isCommunityPartner()) {
            $assistRestaurant = request()->attributes->get('assist_restaurant');
            $grant = request()->attributes->get('assist_grant');
            if (
                !($assistRestaurant instanceof Post)
                || (int) $assistRestaurant->id !== (int) $restaurant->id
                || !($grant instanceof AssistGrant)
            ) {
                return false;
            }

            $requestedPermissions = is_array($permissions) ? $permissions : [$permissions];
            $viewPermissions = ['inventory.view', 'inventory.report.view'];
            $managePermissions = ['inventory.manage', 'inventory.ingredients.manage', 'inventory.stock.manage'];
            $requiresManage = !array_intersect($viewPermissions, $requestedPermissions)
                && (bool) array_intersect($managePermissions, $requestedPermissions);
            $assistPermission = $requiresManage ? 'assist.inventory.manage' : 'assist.inventory.view';

            return app(AssistPermissions::class)->grantHas($grant, $assistPermission)
                || (!$requiresManage && app(AssistPermissions::class)->grantHas($grant, 'assist.inventory.manage'));
        }

        $allowedPermissions = array_values(array_unique(array_merge(
            ['inventory.manage'],
            is_array($permissions) ? $permissions : [$permissions]
        )));
        $assignedUserIds = json_decode($restaurant->user_ids ?? '[]', true);
        $isAssigned = is_array($assignedUserIds)
            && in_array((int) $user->id, array_map('intval', $assignedUserIds), true);
        $ownsRestaurant = (int) $restaurant->user_id === (int) $user->id;

        return ($ownsRestaurant || $isAssigned) && $user->hasPermission($allowedPermissions);
    }

    private function accessibleRestaurants()
    {
        $user = Auth::user();

        if ($user && $user->isCommunityPartner()) {
            $restaurant = request()->attributes->get('assist_restaurant');

            return $restaurant instanceof Post
                ? collect([$restaurant->only(['id', 'title', 'slug'])])
                : collect();
        }

        return Post::where(function ($query) use ($user) {
            $query->where('user_id', $user->id)
                ->orWhereJsonContains('user_ids', $user->id);
        })->orderBy('title')->get(['id', 'title', 'slug']);
    }

    private function labels(): array
    {
        return [
            'inventory' => 'انبارداری',
            'subtitle' => 'مدیریت مواد اولیه و موجودی محصولات منو',
            'ingredients' => 'مواد اولیه',
            'menuStock' => 'موجودی منو',
            'report' => 'گزارش موجودی',
            'addIngredient' => 'افزودن ماده اولیه',
            'editIngredient' => 'ویرایش ماده اولیه',
            'restock' => 'شارژ موجودی',
            'updateStock' => 'بروزرسانی موجودی',
            'save' => 'ذخیره',
            'cancel' => 'انصراف',
            'delete' => 'حذف',
            'name' => 'نام',
            'description' => 'توضیحات',
            'quantity' => 'موجودی',
            'minimum' => 'حداقل موجودی',
            'unit' => 'واحد',
            'status' => 'وضعیت',
            'actions' => 'عملیات',
            'inStock' => 'موجود',
            'lowStock' => 'کم‌موجود',
            'outOfStock' => 'تمام‌شده',
            'search' => 'جستجو...',
            'restaurant' => 'مجموعه',
            'selectRestaurant' => 'انتخاب مجموعه',
            'manageIngredients' => 'تنظیم مواد و موجودی',
            'back' => 'بازگشت به انبار',
            'trackInventory' => 'وصل موجودی محصول به انبار',
            'disableWhenOut' => 'غیرفعال‌سازی خودکار هنگام اتمام موجودی',
            'alertThreshold' => 'آستانه هشدار کم‌موجودی',
            'requiredIngredients' => 'مواد اولیه مورد نیاز',
            'quantityUsed' => 'مقدار مصرف برای هر عدد',
            'availableStock' => 'موجودی انبار',
            'canMake' => 'قابل تهیه',
            'noIngredients' => 'هنوز ماده اولیه‌ای ثبت نشده است.',
            'noMenuItems' => 'هنوز آیتم منویی وجود ندارد.',
            'goToMenu' => 'رفتن به مدیریت منو',
            'confirmDeleteTitle' => 'حذف ماده اولیه',
            'confirmDeleteMessage' => 'آیا از حذف این ماده اولیه مطمئن هستید؟',
        ];
    }

    private function permissionsPayload(): array
    {
        $user = Auth::user();

        if ($user && $user->isCommunityPartner()) {
            $grant = request()->attributes->get('assist_grant');
            $assistPermissions = app(AssistPermissions::class);
            $canManage = $grant instanceof AssistGrant
                && $assistPermissions->grantHas($grant, 'assist.inventory.manage');
            $canView = $canManage || (
                $grant instanceof AssistGrant
                && $assistPermissions->grantHas($grant, 'assist.inventory.view')
            );

            return [
                'canManageIngredients' => $canManage,
                'canManageStock' => $canManage,
                'canViewReport' => $canView,
                'canDeleteIngredients' => false,
            ];
        }

        return [
            'canManageIngredients' => $user->hasPermission(['inventory.manage', 'inventory.ingredients.manage']),
            'canManageStock' => $user->hasPermission(['inventory.manage', 'inventory.stock.manage']),
            'canViewReport' => $user->hasPermission(['inventory.manage', 'inventory.report.view']),
            'canDeleteIngredients' => $user->hasPermission(['inventory.manage', 'inventory.ingredients.manage']),
        ];
    }

    private function mapIngredient(Ingredient $ingredient): array
    {
        return [
            'id' => $ingredient->id,
            'name' => $ingredient->name,
            'description' => $ingredient->description,
            'quantity' => (float) $ingredient->quantity,
            'minimum_quantity' => (float) $ingredient->minimum_quantity,
            'unit' => $ingredient->unit,
            'needs_restock' => $ingredient->needsRestock(),
            'is_out' => (float) $ingredient->quantity <= 0,
            'menu_items_count' => $ingredient->menu_items_count ?? $ingredient->menuItems()->count(),
        ];
    }

    private function mapMenuItem(Menu $item): array
    {
        $image = $item->image
            ? asset('storage/menu/' . $item->image)
            : null;

        return [
            'id' => $item->id,
            'name' => $item->name,
            'description' => $item->description,
            'price' => Auth::user()?->isCommunityPartner() ? null : $item->price,
            'image_url' => $image,
            'category' => $item->category?->name,
            'track_inventory' => (bool) $item->track_inventory,
            'stock_quantity' => (int) $item->stock_quantity,
            'disable_when_out_of_stock' => (bool) $item->disable_when_out_of_stock,
            'restock_alert_quantity' => (int) $item->restock_alert_quantity,
            'is_low_stock' => $item->isLowStock(),
            'is_out' => (bool) $item->track_inventory && (int) $item->stock_quantity <= 0,
            'active' => (bool) $item->active,
            'ingredients_count' => $item->ingredients_count ?? $item->ingredients->count(),
        ];
    }

    /**
     * صفحه انتخاب مجموعه برای مدیریت انبار
     */
    public function selectRestaurant()
    {
        $restaurants = $this->accessibleRestaurants();

        if ($restaurants->count() === 1) {
            return redirect()->route('inventory.index', $restaurants->first()->id);
        }

        return Inertia::render('User/Inventory/Select', [
            'assistMode' => false,
            'restaurants' => $restaurants,
            'labels' => $this->labels(),
            'permissions' => $this->permissionsPayload(),
        ]);
    }

    /**
     * نمایش صفحه انبارداری و مواد اولیه
     */
    public function index(Post $restaurant)
    {
        if (!$this->userCanAccessRestaurant($restaurant, [
            'inventory.view',
            'inventory.ingredients.manage',
            'inventory.stock.manage',
            'inventory.report.view',
        ])) {
            return abort(404);
        }

        $ingredients = $restaurant->ingredients()
            ->withCount('menuItems')
            ->orderBy('name')
            ->get()
            ->map(fn (Ingredient $ingredient) => $this->mapIngredient($ingredient));

        $menuItems = $restaurant->menu()
            ->with(['category:id,name'])
            ->withCount('ingredients')
            ->orderBy('name')
            ->get()
            ->map(fn (Menu $item) => $this->mapMenuItem($item));

        $lowIngredientCount = $ingredients->where('needs_restock', true)->count();
        $lowMenuCount = $menuItems->where('is_low_stock', true)->count();

        return Inertia::render('User/Inventory/Index', [
            'assistMode' => $this->isAssistMode(),
            'assistContext' => $this->assistContextProps(),
            'restaurant' => [
                'id' => $restaurant->id,
                'title' => $restaurant->title,
            ],
            'restaurants' => $this->accessibleRestaurants(),
            'ingredients' => $ingredients,
            'menuItems' => $menuItems,
            'stats' => [
                'ingredients' => $ingredients->count(),
                'low_ingredients' => $lowIngredientCount,
                'menu_items' => $menuItems->count(),
                'tracked_menu' => $menuItems->where('track_inventory', true)->count(),
                'low_menu' => $lowMenuCount,
            ],
            'units' => ['عدد', 'گرم', 'کیلوگرم', 'میلی‌لیتر', 'لیتر', 'قاشق'],
            'labels' => $this->labels(),
            'permissions' => $this->permissionsPayload(),
        ]);
    }

    /**
     * افزودن ماده اولیه جدید
     */
    public function addIngredient(Request $request, Post $restaurant)
    {
        if (!$this->userCanAccessRestaurant($restaurant, 'inventory.ingredients.manage')) {
            return abort(404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'quantity' => 'required|numeric|min:0',
            'minimum_quantity' => 'required|numeric|min:0',
            'unit' => 'required|string|max:50',
        ]);

        $ingredient = new Ingredient();
        $ingredient->fill($validated);
        $ingredient->post_id = $restaurant->id;
        $ingredient->save();
        $this->auditAssistOperation($request, 'assist.inventory.ingredient.created', 'ingredient', (int) $ingredient->id);

        return back()->with('success', 'ماده اولیه با موفقیت افزوده شد.');
    }

    /**
     * بروزرسانی ماده اولیه
     */
    public function updateIngredient(Request $request, Post $restaurant)
    {
        if (!$this->userCanAccessRestaurant($restaurant, 'inventory.ingredients.manage')) {
            return abort(404);
        }

        $validated = $request->validate([
            'id' => 'required|exists:ingredients,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'quantity' => 'required|numeric|min:0',
            'minimum_quantity' => 'required|numeric|min:0',
            'unit' => 'required|string|max:50',
        ]);

        $ingredient = Ingredient::findOrFail($validated['id']);

        if ((int) $ingredient->post_id !== (int) $restaurant->id) {
            return abort(404);
        }

        $ingredient->fill(collect($validated)->except('id')->all());
        $ingredient->save();
        $this->auditAssistOperation($request, 'assist.inventory.ingredient.updated', 'ingredient', (int) $ingredient->id);

        return back()->with('success', 'ماده اولیه بروزرسانی شد.');
    }

    /**
     * حذف ماده اولیه
     */
    public function deleteIngredient(Post $restaurant, Ingredient $ingredient)
    {
        abort_if(Auth::user()?->isCommunityPartner(), 403);

        if (!$this->userCanAccessRestaurant($restaurant, 'inventory.ingredients.manage')) {
            return abort(404);
        }

        if ((int) $ingredient->post_id !== (int) $restaurant->id) {
            return abort(404);
        }

        if ($ingredient->menuItems()->count() > 0) {
            return back()->with('error', 'این ماده اولیه در محصولات منو استفاده شده و قابل حذف نیست.');
        }

        $ingredient->delete();

        return back()->with('success', 'ماده اولیه حذف شد.');
    }

    /**
     * افزودن موجودی ماده اولیه
     */
    public function restockIngredient(Request $request, Post $restaurant)
    {
        if (!$this->userCanAccessRestaurant($restaurant, ['inventory.ingredients.manage', 'inventory.stock.manage'])) {
            return abort(404);
        }

        $validated = $request->validate([
            'id' => 'required|exists:ingredients,id',
            'quantity' => 'required|numeric|min:0.01',
        ]);

        $ingredient = Ingredient::findOrFail($validated['id']);

        if ((int) $ingredient->post_id !== (int) $restaurant->id) {
            return abort(404);
        }

        $ingredient->addStock($validated['quantity']);
        $this->auditAssistOperation($request, 'assist.inventory.ingredient.restocked', 'ingredient', (int) $ingredient->id);

        return back()->with('success', 'موجودی ماده اولیه شارژ شد.');
    }

    /**
     * مدیریت ارتباط محصول با مواد اولیه
     */
    public function manageMenuIngredients(Post $restaurant, Menu $menu)
    {
        if (!$this->userCanAccessRestaurant($restaurant, 'inventory.stock.manage')) {
            return abort(404);
        }

        if ((int) $menu->post_id !== (int) $restaurant->id && (int) $menu->restaurant_id !== (int) $restaurant->id) {
            return abort(404);
        }

        $menu->load(['ingredients', 'category:id,name']);

        $ingredients = $restaurant->ingredients()->orderBy('name')->get()->map(function (Ingredient $ingredient) {
            return [
                'id' => $ingredient->id,
                'name' => $ingredient->name,
                'quantity' => (float) $ingredient->quantity,
                'minimum_quantity' => (float) $ingredient->minimum_quantity,
                'unit' => $ingredient->unit,
            ];
        });

        $linked = $menu->ingredients->map(fn (Ingredient $ingredient) => [
            'ingredient_id' => $ingredient->id,
            'quantity_used' => (float) $ingredient->pivot->quantity_used,
        ])->values();

        return Inertia::render('User/Inventory/MenuItem', [
            'assistMode' => $this->isAssistMode(),
            'assistContext' => $this->assistContextProps(),
            'restaurant' => [
                'id' => $restaurant->id,
                'title' => $restaurant->title,
            ],
            'menu' => [
                'id' => $menu->id,
                'name' => $menu->name,
                'description' => $menu->description,
                'price' => $this->isAssistMode() ? null : $menu->price,
                'image_url' => $menu->image ? asset('storage/menu/' . $menu->image) : null,
                'category' => $menu->category?->name,
                'track_inventory' => (bool) $menu->track_inventory,
                'stock_quantity' => (int) $menu->stock_quantity,
                'disable_when_out_of_stock' => (bool) $menu->disable_when_out_of_stock,
                'restock_alert_quantity' => (int) $menu->restock_alert_quantity,
            ],
            'ingredients' => $ingredients,
            'linkedIngredients' => $linked,
            'labels' => $this->labels(),
            'permissions' => $this->permissionsPayload(),
        ]);
    }

    /**
     * ارتباط محصول با مواد اولیه
     */
    public function updateMenuIngredients(Request $request, Post $restaurant, Menu $menu)
    {
        if (!$this->userCanAccessRestaurant($restaurant, 'inventory.stock.manage')) {
            return abort(404);
        }

        if ((int) $menu->post_id !== (int) $restaurant->id && (int) $menu->restaurant_id !== (int) $restaurant->id) {
            return abort(404);
        }

        $validated = $request->validate([
            'ingredient_ids' => 'nullable|array',
            'ingredient_ids.*' => 'exists:ingredients,id',
            'quantities' => 'nullable|array',
            'quantities.*' => 'numeric|min:0.01',
            'track_inventory' => 'boolean',
            'stock_quantity' => 'required|integer|min:0',
            'disable_when_out_of_stock' => 'boolean',
            'restock_alert_quantity' => 'required|integer|min:0',
        ]);

        $ingredientIds = array_values(array_unique(array_map(
            'intval',
            $validated['ingredient_ids'] ?? []
        )));
        if ($ingredientIds) {
            $ownedIngredientIds = $restaurant->ingredients()
                ->whereIn('id', $ingredientIds)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
            abort_unless(count($ownedIngredientIds) === count($ingredientIds), 404);
        }

        $menu->track_inventory = !empty($validated['track_inventory']) ? 1 : 0;
        $menu->stock_quantity = $validated['stock_quantity'];
        $menu->disable_when_out_of_stock = !empty($validated['disable_when_out_of_stock']) ? 1 : 0;
        $menu->restock_alert_quantity = $validated['restock_alert_quantity'];
        $menu->save();

        if ($menu->track_inventory) {
            $syncData = [];
            $quantities = $validated['quantities'] ?? [];

            foreach ($ingredientIds as $key => $ingredientId) {
                if (!$ingredientId) {
                    continue;
                }
                $syncData[$ingredientId] = [
                    'quantity_used' => $quantities[$key] ?? 1,
                ];
            }

            $menu->ingredients()->sync($syncData);
        }
        $this->auditAssistOperation($request, 'assist.inventory.menu.ingredients.updated', 'menu', (int) $menu->id);

        $redirect = Auth::user()?->isCommunityPartner()
            ? redirect()->route('people.assist.inventory.index', ['restaurant' => $restaurant->id])
            : redirect()->route('inventory.index', $restaurant->id);

        return $redirect
            ->with('success', 'تنظیمات موجودی محصول ذخیره شد.');
    }

    /**
     * بروزرسانی موجودی محصول
     */
    public function updateMenuStock(Request $request, Post $restaurant)
    {
        if (!$this->userCanAccessRestaurant($restaurant, 'inventory.stock.manage')) {
            return abort(404);
        }

        $validated = $request->validate([
            'id' => 'required|exists:menu,id',
            'stock_quantity' => 'required|integer|min:0',
        ]);

        $menu = Menu::findOrFail($validated['id']);

        if ((int) $menu->post_id !== (int) $restaurant->id && (int) $menu->restaurant_id !== (int) $restaurant->id) {
            return abort(404);
        }

        if ($validated['stock_quantity'] > $menu->stock_quantity) {
            $menu->addInventory($validated['stock_quantity'] - $menu->stock_quantity);
        } elseif ($validated['stock_quantity'] < $menu->stock_quantity) {
            $menu->reduceInventory($menu->stock_quantity - $validated['stock_quantity']);
        }
        $this->auditAssistOperation($request, 'assist.inventory.menu.stock.updated', 'menu', (int) $menu->id);

        return back()->with('success', 'موجودی محصول بروزرسانی شد.');
    }

    /**
     * گزارش موجودی
     */
    public function report(Post $restaurant)
    {
        if (!$this->userCanAccessRestaurant($restaurant, 'inventory.report.view')) {
            return abort(404);
        }

        $lowStockIngredients = $restaurant->ingredients()
            ->whereRaw('quantity <= minimum_quantity')
            ->orderBy('name')
            ->get()
            ->map(fn (Ingredient $ingredient) => $this->mapIngredient($ingredient));

        $lowStockMenuItems = $restaurant->menu()
            ->where('track_inventory', 1)
            ->whereRaw('stock_quantity <= restock_alert_quantity')
            ->with(['category:id,name'])
            ->withCount('ingredients')
            ->orderBy('name')
            ->get()
            ->map(fn (Menu $item) => $this->mapMenuItem($item));

        return Inertia::render('User/Inventory/Report', [
            'assistMode' => $this->isAssistMode(),
            'assistContext' => $this->assistContextProps(),
            'restaurant' => [
                'id' => $restaurant->id,
                'title' => $restaurant->title,
            ],
            'restaurants' => $this->accessibleRestaurants(),
            'stats' => [
                'ingredients' => $restaurant->ingredients()->count(),
                'low_ingredients' => $lowStockIngredients->count(),
                'low_menu' => $lowStockMenuItems->count(),
            ],
            'lowStockIngredients' => $lowStockIngredients,
            'lowStockMenuItems' => $lowStockMenuItems,
            'labels' => $this->labels(),
            'permissions' => $this->permissionsPayload(),
        ]);
    }

    private function isAssistMode(): bool
    {
        return Auth::user()?->isCommunityPartner() === true
            && request()->attributes->get('assist_restaurant') instanceof Post;
    }

    private function auditAssistOperation(Request $request, string $action, string $entityType, int $entityId): void
    {
        if (!$this->isAssistMode()) {
            return;
        }

        app(AssistAccessService::class)->audit(
            $request,
            $request->attributes->get('assist_session'),
            $request->attributes->get('assist_grant'),
            $action,
            'assist.inventory.manage',
            [],
            $entityType,
            $entityId
        );
    }

    private function assistContextProps(): ?array
    {
        if (!$this->isAssistMode()) {
            return null;
        }

        $request = request();
        $restaurant = $request->attributes->get('assist_restaurant');
        $owner = $request->attributes->get('assist_owner');
        $session = $request->attributes->get('assist_session');
        $grant = $request->attributes->get('assist_grant');

        return [
            'cafe' => ['id' => $restaurant->id, 'title' => $restaurant->title],
            'ownerName' => $owner?->name ?? '',
            'prName' => $request->user()->name ?? '',
            'restaurantId' => $restaurant->id,
            'sessionExpiresAt' => $session?->expires_at?->toIso8601String(),
            'permissions' => $grant instanceof AssistGrant
                ? app(AssistPermissions::class)->effectivePermissions($grant)
                : [],
        ];
    }
}
