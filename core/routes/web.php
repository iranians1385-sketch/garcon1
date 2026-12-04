<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\User\ReportController;
use App\Http\Controllers\User\PostController;
use App\Http\Controllers\User\GarconController;
use App\Http\Controllers\User\LoyaltyController;
use App\Http\Controllers\User\OpenAccountController;
use App\Http\Controllers\User\EmployeePushExampleController;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;
use App\Http\Controllers\People\HomeController as PeopleHomeController;
use App\Http\Controllers\People\CafeController as PeopleCafeController;
use App\Http\Controllers\People\JournalController as PeopleJournalController;
use App\Http\Controllers\People\CommunityController as PeopleCommunityController;
use App\Http\Controllers\People\JourneyController as PeopleJourneyController;
use App\Http\Controllers\People\AssistController;
use App\Http\Controllers\People\AssistMenuController;
use App\Http\Controllers\People\AssistTableController;
use App\Http\Controllers\People\AssistOrderController;
use App\Http\Controllers\People\AssistSettingsController;
use App\Http\Controllers\People\AssistLoyaltyController;
use App\Http\Controllers\People\AdminController as PeopleAdminController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

/* Clear Cache */

Route::get('/clear-cache', function () {
    \Illuminate\Support\Facades\Artisan::call('optimize:clear');
    quick_alert_success('Cache cleared.');
    return back();
});

// Install routes
Route::prefix('install')->group(function () {
    Route::middleware('notInstalled')->group(function () {
        Route::get('/', 'InstallController@index')->name('install');
        Route::get('/requirements', 'InstallController@requirements')->name('install.requirements');
        Route::get('/permissions', 'InstallController@permissions')->name('install.permissions');
        Route::get('/database', 'InstallController@database')->name('install.database');
        Route::post('/database', 'InstallController@updateEnv');
        Route::get('/update-database', 'InstallController@updateDatabase')->name('install.update_database');
        Route::get('/admin', 'InstallController@admin')->name('install.admin');
        Route::post('/admin', 'InstallController@createAdmin');
    });

    Route::get('/complete', 'InstallController@complete')->name('install.complete');
});

/* Routs With Laravel Localization */
if (!config('settings.include_language_code')) {
    $middlewares = [
        'middleware' => ['installed', 'checkUserIsBanned', 'quickcms.localize'],
    ];
} else {
    $middlewares = [
        'prefix' => LaravelLocalization::setLocale(),
        'middleware' => ['installed', 'checkUserIsBanned', 'localize', 'localizationRedirect', 'localeSessionRedirect'],
    ];
}

Route::group($middlewares, function () {

    /* AUTH ROUTES */
    require __DIR__ . '/auth.php';

    /* FRONTEND ROUTES */
    Route::controller('HomeController')->group(function () {
        Route::get('/', 'index')->name('home');
        Route::get('faq', 'faqs')->name('faqs');
        Route::get('testimonials', 'testimonials')->name('testimonials');
        Route::get('contact', 'contact')->name('contact');
        Route::post('contact', 'contactSend')->name('contact.send');
        Route::get('cookie-policy', 'cookiePolicy')->name('cookie.policy');
        Route::get('privacy-policy', 'privacyPolicy')->name('privacy.policy');
        Route::get('feedback', 'feedback')->name('feedback');
        Route::post('feedback', 'feedbackSend')->name('feedback.send');
        Route::get('pricing', 'pricing')->name('pricing');
        // SEO money pages — must stay before catch-all {slug} publicView
        Route::get('digital-menu', 'digitalMenu')->name('digital-menu');
        Route::get('online-ordering', 'onlineOrdering')->name('online-ordering');
        Route::get('page/{slug}', 'page')->name('page');
        Route::post('newsletter', 'newsletter')->name('newsletter');
        Route::get('csrf-token/refresh', 'refreshCsrfToken')->name('csrf.token.refresh');

        if (!config('settings.include_language_code')) {
            Route::get('lang/{lang}', 'localize')->where('lang', '^[a-z]{2}$')->name('localize');
        }
    });

    Route::controller('BlogController')->group(function () {
        Route::get('/blog', 'index')->name('blog.index');
        Route::get('blog/category/{slug}', 'category')->name('blog.category');
        Route::get('blog/tags/{slug}', 'tag')->name('blog.tag');
        Route::get('blog/{id}/{slug?}', 'single')->name('blog.single');
        Route::post('blog/{id}/{slug?}', 'comment')->name('blog.comment');
    });
    // ... existing code ...
    Route::get('order/status/{uniqueCode}', 'User\OrderStatusController@show')->name('order.status');
    Route::get('order/status/{uniqueCode}/check', 'User\OrderStatusController@checkStatus')->name('order.status.check');
    // ... existing code ...
    /* FRONTEND LOGIN REQUIRED */
    Route::group(['namespace' => 'SalesRep', 'prefix' => 'sales-rep', 'middleware' => ['auth', 'sales_rep']], function () {
        Route::get('dashboard', 'DashboardController@index')->name('sales-rep.dashboard');
        Route::get('earnings', 'EarningController@index')->name('sales-rep.earnings');
        Route::get('withdrawals', 'WithdrawalController@index')->name('sales-rep.withdrawals');
        Route::post('withdrawals', 'WithdrawalController@store')->name('sales-rep.withdrawals.store');
        Route::delete('withdrawals/{withdrawal}', 'WithdrawalController@destroy')->name('sales-rep.withdrawals.destroy');
    });

    /* GARCON PEOPLE — Community Partner (PR) workspace + Garcon Assist */
    Route::prefix('people')->name('people.')->middleware(['auth', 'community_partner'])->group(function () {
        Route::get('/', [PeopleHomeController::class, 'index'])->name('home');

        Route::get('cafes', [PeopleCafeController::class, 'index'])->name('cafes.index');
        Route::get('cafes/{restaurant}', [PeopleCafeController::class, 'show'])->name('cafes.show')->whereNumber('restaurant');
        Route::post('cafes/{restaurant}/contacts', [PeopleCafeController::class, 'storeContact'])->name('cafes.contacts.store')->whereNumber('restaurant');
        Route::put('cafes/{restaurant}/contacts/{contact}', [PeopleCafeController::class, 'updateContact'])->name('cafes.contacts.update')->whereNumber('restaurant')->whereNumber('contact');
        Route::put('cafes/{restaurant}/relationship', [PeopleCafeController::class, 'updateRelationship'])->name('cafes.relationship.update')->whereNumber('restaurant');

        Route::get('journal', [PeopleJournalController::class, 'index'])->name('journal.index');
        Route::post('journal', [PeopleJournalController::class, 'store'])->name('journal.store');
        Route::put('journal/{entry}', [PeopleJournalController::class, 'update'])->name('journal.update')->whereNumber('entry');

        Route::get('community', [PeopleCommunityController::class, 'index'])->name('community.index');
        Route::post('community', [PeopleCommunityController::class, 'store'])->name('community.store');
        Route::put('community/{post}', [PeopleCommunityController::class, 'update'])->name('community.update')->whereNumber('post');
        Route::post('community/{post}/react', [PeopleCommunityController::class, 'react'])->name('community.react')->whereNumber('post');

        Route::get('journey', [PeopleJourneyController::class, 'index'])->name('journey.index');

        Route::prefix('assist')->name('assist.')->group(function () {
            Route::get('/', [AssistController::class, 'index'])->name('index');
            Route::post('{restaurant}/start', [AssistController::class, 'start'])->name('start')->whereNumber('restaurant');
            Route::post('{restaurant}/end', [AssistController::class, 'end'])->name('end')->whereNumber('restaurant');

            Route::middleware('assist:assist.cafe.profile.view')->group(function () {
                Route::get('{restaurant}', [AssistController::class, 'workspace'])->name('workspace')->whereNumber('restaurant');
                Route::get('{restaurant}/panel/venues', [AssistController::class, 'venues'])->name('panel.venues')->whereNumber('restaurant');
                Route::post('{restaurant}/observations', [\App\Http\Controllers\People\JournalController::class, 'storeAssistObservation'])->name('observations.store')->whereNumber('restaurant');
            });

            Route::get('{restaurant}/panel/orders', [PostController::class, 'orders'])
                ->middleware('assist:assist.orders.view')
                ->name('panel.orders')
                ->whereNumber('restaurant');
            Route::get('{restaurant}/panel/garcon', [GarconController::class, 'index'])
                ->middleware('assist:assist.orders.view')
                ->name('panel.garcon')
                ->whereNumber('restaurant');

            Route::middleware('assist:assist.menu.category.manage')->group(function () {
                Route::post('{restaurant}/menu/categories', [AssistMenuController::class, 'storeCategory'])->name('menu.categories.store')->whereNumber('restaurant');
                Route::put('{restaurant}/menu/categories/{category}', [AssistMenuController::class, 'updateCategory'])->name('menu.categories.update')->whereNumber('restaurant')->whereNumber('category');
            });

            Route::middleware('assist:assist.menu.item.manage')->group(function () {
                Route::post('{restaurant}/menu/items', [AssistMenuController::class, 'storeItem'])->name('menu.items.store')->whereNumber('restaurant');
                Route::put('{restaurant}/menu/items/{item}', [AssistMenuController::class, 'updateItem'])->name('menu.items.update')->whereNumber('restaurant')->whereNumber('item');
            });

            Route::middleware('assist:assist.tables.manage')->group(function () {
                Route::post('{restaurant}/tables', [AssistTableController::class, 'store'])->name('tables.store')->whereNumber('restaurant');
                Route::put('{restaurant}/tables/{table}', [AssistTableController::class, 'update'])->name('tables.update')->whereNumber('restaurant')->whereNumber('table');
            });

            Route::middleware('assist:assist.orders.status.update')->group(function () {
                Route::put('{restaurant}/orders/{order}/status', [AssistOrderController::class, 'updateStatus'])->name('orders.status')->whereNumber('restaurant')->whereNumber('order');
            });

            Route::middleware('assist:assist.settings.operational')->group(function () {
                Route::put('{restaurant}/settings', [AssistSettingsController::class, 'update'])->name('settings.update')->whereNumber('restaurant');
            });

            Route::prefix('{restaurant}/loyalty')->name('loyalty.')
                ->middleware('assist:assist.loyalty.view')
                ->group(function () {
                    Route::get('/', [AssistLoyaltyController::class, 'dashboard'])->name('dashboard');
                    Route::get('customers', [AssistLoyaltyController::class, 'customers'])->name('customers');
                    Route::get('customers/{customer}', [AssistLoyaltyController::class, 'customerShow'])
                        ->name('customers.show')
                        ->whereNumber('customer');
                });

            Route::prefix('{restaurant}/inventory')->name('inventory.')->group(function () {
                Route::get('/', [\App\Http\Controllers\User\InventoryController::class, 'index'])
                    ->name('index')
                    ->middleware('assist:assist.inventory.view')
                    ->whereNumber('restaurant');
                Route::post('ingredient', [\App\Http\Controllers\User\InventoryController::class, 'addIngredient'])
                    ->name('addIngredient')
                    ->middleware('assist:assist.inventory.manage')
                    ->whereNumber('restaurant');
                Route::put('ingredient', [\App\Http\Controllers\User\InventoryController::class, 'updateIngredient'])
                    ->name('updateIngredient')
                    ->middleware('assist:assist.inventory.manage')
                    ->whereNumber('restaurant');
                Route::post('ingredient/restock', [\App\Http\Controllers\User\InventoryController::class, 'restockIngredient'])
                    ->name('restockIngredient')
                    ->middleware('assist:assist.inventory.manage')
                    ->whereNumber('restaurant');
                Route::get('menu/{menu}', [\App\Http\Controllers\User\InventoryController::class, 'manageMenuIngredients'])
                    ->name('manageMenuIngredients')
                    ->middleware('assist:assist.inventory.manage')
                    ->whereNumber('restaurant')
                    ->whereNumber('menu');
                Route::post('menu/{menu}', [\App\Http\Controllers\User\InventoryController::class, 'updateMenuIngredients'])
                    ->name('updateMenuIngredients')
                    ->middleware('assist:assist.inventory.manage')
                    ->whereNumber('restaurant')
                    ->whereNumber('menu');
                Route::post('menu-stock', [\App\Http\Controllers\User\InventoryController::class, 'updateMenuStock'])
                    ->name('updateMenuStock')
                    ->middleware('assist:assist.inventory.manage')
                    ->whereNumber('restaurant');
                Route::get('report', [\App\Http\Controllers\User\InventoryController::class, 'report'])
                    ->name('report')
                    ->middleware('assist:assist.inventory.view')
                    ->whereNumber('restaurant');
            });

            Route::get('{restaurant}/access', [\App\Http\Controllers\User\AccountantController::class, 'assistIndex'])
                ->name('access.index')
                ->middleware('assist:assist.access.roles.manage.limited')
                ->whereNumber('restaurant');
            Route::put('{restaurant}/access/{user}/role', [\App\Http\Controllers\User\AccountantController::class, 'assistUpdateRole'])
                ->name('access.role.update')
                ->middleware('assist:assist.access.roles.manage.limited')
                ->whereNumber('restaurant')
                ->whereNumber('user');
        });
    });

    /* GARCON PEOPLE ADMIN — leadership only, separate from the PR workspace */
    Route::prefix('people/admin')->name('people.admin.')->middleware(['auth', 'admin'])->group(function () {
        Route::get('/', [PeopleAdminController::class, 'index'])->name('index');
        Route::post('partners', [PeopleAdminController::class, 'storePartner'])->name('partners.store');
        Route::put('partners/{partner}', [PeopleAdminController::class, 'updatePartner'])->name('partners.update')->whereNumber('partner');
        Route::post('grants', [PeopleAdminController::class, 'storeGrant'])->name('grants.store');
        Route::put('grants/{grant}', [PeopleAdminController::class, 'updateGrant'])->name('grants.update')->whereNumber('grant');
        Route::post('grants/{grant}/revoke', [PeopleAdminController::class, 'revokeGrant'])->name('grants.revoke')->whereNumber('grant');
    });

    Route::get('dashboard', [\App\Http\Controllers\User\DashboardController::class, 'index'])
        ->name('dashboard')
        ->middleware(['auth', 'not_sales_rep']);

    Route::group(['namespace' => 'User', 'middleware' => ['auth', 'not_sales_rep', 'not_community_partner']], function () {

        Route::get('garcon/{restaurant}/feed', 'GarconController@feed')->name('garcon.feed')
            ->middleware('permission:orders.view,orders.status.manage,orders.waiter_calls.manage')
            ->whereNumber('restaurant');
        Route::get('garcon/{restaurant}/voice/context', 'VoiceAssistantController@context')->name('garcon.voice.context')
            ->middleware('permission:orders.view,orders.status.manage,orders.waiter_calls.manage')
            ->whereNumber('restaurant');
        Route::post('garcon/{restaurant}/voice/ai/validate', 'VoiceAssistantController@validateTranscript')->name('garcon.voice.ai.validate')
            ->middleware(['permission:orders.view,orders.status.manage,orders.waiter_calls.manage', 'throttle:20,1'])
            ->whereNumber('restaurant');
        Route::post('garcon/{restaurant}/voice/log', 'VoiceAssistantController@log')->name('garcon.voice.log')
            ->middleware(['permission:orders.view,orders.status.manage,orders.waiter_calls.manage', 'throttle:120,1'])
            ->whereNumber('restaurant');
        // grokbot9: link a voice-created order to the loyalty club (find by phone / quick-create)
        Route::post('garcon/{restaurant}/voice/customer', 'VoiceAssistantController@attachCustomer')->name('garcon.voice.customer')
            ->middleware(['permission:orders.view,orders.status.manage,orders.waiter_calls.manage', 'throttle:60,1'])
            ->whereNumber('restaurant');
        // opt-in local audio samples for recognizer tuning (stored in storage/app/voice-samples)
        Route::post('garcon/{restaurant}/voice/sample', 'VoiceAssistantController@sample')->name('garcon.voice.sample')
            ->middleware(['permission:orders.view,orders.status.manage,orders.waiter_calls.manage', 'throttle:60,1'])
            ->whereNumber('restaurant');
        Route::get('garcon/{restaurant?}', 'GarconController@index')->name('garcon.floor')
            ->middleware('permission:orders.view,orders.status.manage,orders.waiter_calls.manage')
            ->whereNumber('restaurant');

        Route::get('app/download', [\App\Http\Controllers\MobileAppDownloadController::class, 'show'])->name('app.download');
        Route::get('app/download/apk', [\App\Http\Controllers\MobileAppDownloadController::class, 'file'])->name('app.download.file');
        Route::post('app/push-test', EmployeePushExampleController::class)->name('app.push-test');

        Route::get('reports/sales', 'ReportController@salesReport')->name('reports.sales')
            ->middleware('permission:reports.sales.view');

        Route::get('reports/sales/export', [ReportController::class, 'exportSalesReport'])->name('reports.sales.export')
            ->middleware('permission:reports.sales.view');

        Route::controller(OpenAccountController::class)->prefix('open-accounts')->name('open-accounts.')->group(function () {
            Route::get('/', 'index')->name('index')
                ->middleware('permission:orders.view,orders.manage,orders.status.manage');
            Route::get('/lookup', 'lookup')->name('lookup')
                ->middleware('permission:orders.view,orders.manage,orders.status.manage');
            Route::post('/customers/{customer}/settle', 'settle')->name('settle')
                ->middleware('permission:orders.manage,orders.status.manage');
        });

        Route::controller(LoyaltyController::class)->prefix('loyalty')->name('loyalty.')->group(function () {
            Route::get('/', 'dashboard')->name('dashboard')
                ->middleware('permission:loyalty.view,loyalty.manage');
            Route::get('/customers', 'customers')->name('customers')
                ->middleware('permission:loyalty.view,loyalty.manage');
            Route::get('/customers/{customer}', 'customerShow')->name('customers.show')
                ->middleware('permission:loyalty.view,loyalty.manage');
            Route::put('/customers/{customer}', 'updateCustomer')->name('customers.update')
                ->middleware('permission:loyalty.manage');
            Route::post('/customers/{customer}/points', 'adjustPoints')->name('customers.points')
                ->middleware('permission:loyalty.manage');
            Route::get('/settings', 'settings')->name('settings')
                ->middleware('permission:loyalty.manage');
            Route::put('/settings', 'updateSettings')->name('settings.update')
                ->middleware('permission:loyalty.manage');
            Route::get('/coupons', 'coupons')->name('coupons')
                ->middleware('permission:loyalty.manage,loyalty.campaigns');
            Route::post('/coupons', 'storeCoupon')->name('coupons.store')
                ->middleware('permission:loyalty.manage,loyalty.campaigns');
            Route::put('/coupons/{coupon}', 'updateCoupon')->name('coupons.update')
                ->middleware('permission:loyalty.manage,loyalty.campaigns');
            Route::delete('/coupons/{coupon}', 'destroyCoupon')->name('coupons.destroy')
                ->middleware('permission:loyalty.manage,loyalty.campaigns');
            Route::post('/coupons/{coupon}/sms', 'sendCouponSms')->name('coupons.sms')
                ->middleware('permission:loyalty.manage,loyalty.campaigns,loyalty.sms');
            Route::get('/campaigns', 'campaigns')->name('campaigns')
                ->middleware('permission:loyalty.campaigns,loyalty.manage');
            Route::post('/campaigns', 'storeCampaign')->name('campaigns.store')
                ->middleware('permission:loyalty.campaigns,loyalty.manage');
            Route::put('/campaigns/{campaign}', 'updateCampaign')->name('campaigns.update')
                ->middleware('permission:loyalty.campaigns,loyalty.manage');
            Route::delete('/campaigns/{campaign}', 'destroyCampaign')->name('campaigns.destroy')
                ->middleware('permission:loyalty.campaigns,loyalty.manage');
            Route::get('/sms', 'sms')->name('sms')
                ->middleware('permission:loyalty.sms,loyalty.manage');
            Route::post('/sms', 'sendSms')->name('sms.send')
                ->middleware('permission:loyalty.sms,loyalty.manage');
            Route::post('/backfill', 'backfill')->name('backfill')
                ->middleware('permission:loyalty.manage');
        });

        // Legacy /restaurants URLs → /venues
        Route::any('restaurants/{path?}', function (?string $path = null) {
            $target = 'venues' . ($path !== null && $path !== '' ? '/' . $path : '');
            $query = request()->getQueryString();
            return redirect($query ? ($target . '?' . $query) : $target, 301);
        })->where('path', '.*');

        Route::get('venues', 'PostController@index')->name('venues.index')
            ->middleware('permission:restaurants.manage,restaurants.view,restaurants.create,restaurants.edit,restaurants.delete,restaurants.qr.manage,restaurants.journeys.manage,menu.view,menu.manage,orders.view,orders.manage,inventory.view,inventory.manage');
        Route::get('venues/create', 'PostController@create')->name('venues.create')
            ->middleware('permission:restaurants.manage,restaurants.create');
        Route::post('venues', 'PostController@store')->name('venues.store')
            ->middleware('permission:restaurants.manage,restaurants.create');
        Route::get('venues/{restaurant}', 'PostController@show')->name('venues.show')
            ->middleware('permission:restaurants.manage,restaurants.view,restaurants.edit');
        Route::get('venues/{restaurant}/edit', 'PostController@edit')->name('venues.edit')
            ->middleware('permission:restaurants.manage,restaurants.edit');
        Route::get('venues/{restaurant}/setup', 'PostController@setup')->name('venues.setup')
            ->middleware('permission:restaurants.manage,restaurants.create,restaurants.edit');
        Route::post('venues/{restaurant}/setup/preview-seen', 'PostController@markSetupPreviewSeen')->name('venues.setup.preview')
            ->middleware('permission:restaurants.manage,restaurants.create,restaurants.edit');
        Route::put('venues/{restaurant}', 'PostController@update')->name('venues.update')
            ->middleware('permission:restaurants.manage,restaurants.edit');
        Route::post('venues/{restaurant}/theme-colors', 'PostController@saveThemeColors')->name('venues.theme-colors')
            ->middleware('permission:restaurants.manage,restaurants.edit');
        Route::patch('venues/{restaurant}', 'PostController@update')
            ->middleware('permission:restaurants.manage,restaurants.edit');
        Route::delete('venues/{restaurant}', 'PostController@destroy')->name('venues.destroy')
            ->middleware('permission:restaurants.manage,restaurants.delete');


        Route::controller('PostController')->group(function () {
            Route::get('venues/{restaurant}/qr-builder', 'qrBuilder')
                ->name('venues.qrbuilder')
                ->middleware('permission:restaurants.manage,restaurants.qr.manage');

            Route::post('venues/{restaurant}/qr-builder', 'qrBuilderSave')
                ->middleware('permission:restaurants.manage,restaurants.qr.manage');

            Route::get('venues/{restaurant}/journeys', 'journeys')
                ->name('venues.journeys')
                ->middleware('permission:restaurants.manage,restaurants.journeys.manage');

            Route::post('venues/{restaurant}/journeys', 'saveJourneys')
                ->name('venues.journeys.save')
                ->middleware('permission:restaurants.manage,restaurants.journeys.manage');

            /* کنترل میز و محیط نشستن */
            Route::get('venues/{restaurant}/seating', 'SeatingController@index')
                ->name('venues.seating')
                ->middleware('permission:restaurants.manage,restaurants.edit,orders.view');
            Route::post('venues/{restaurant}/seating/enable', 'SeatingController@enable')
                ->name('venues.seating.enable')
                ->middleware('permission:restaurants.manage,restaurants.edit');
            Route::get('venues/{restaurant}/seating/board-data', 'SeatingController@boardData')
                ->name('venues.seating.boardData')
                ->middleware('permission:restaurants.manage,restaurants.edit,orders.view');
            Route::post('venues/{restaurant}/seating/zones', 'SeatingController@storeZone')
                ->name('venues.seating.zones.store')
                ->middleware('permission:restaurants.manage,restaurants.edit');
            Route::put('venues/{restaurant}/seating/zones/{zone}', 'SeatingController@updateZone')
                ->name('venues.seating.zones.update')
                ->middleware('permission:restaurants.manage,restaurants.edit');
            Route::delete('venues/{restaurant}/seating/zones/{zone}', 'SeatingController@destroyZone')
                ->name('venues.seating.zones.destroy')
                ->middleware('permission:restaurants.manage,restaurants.edit');
            Route::post('venues/{restaurant}/seating/tables', 'SeatingController@storeTable')
                ->name('venues.seating.tables.store')
                ->middleware('permission:restaurants.manage,restaurants.edit');
            Route::put('venues/{restaurant}/seating/tables/{table}', 'SeatingController@updateTable')
                ->name('venues.seating.tables.update')
                ->middleware('permission:restaurants.manage,restaurants.edit');
            Route::patch('venues/{restaurant}/seating/tables/{table}/status', 'SeatingController@updateTableStatus')
                ->name('venues.seating.tables.status')
                ->middleware('permission:restaurants.manage,restaurants.edit,orders.view');
            Route::delete('venues/{restaurant}/seating/tables/{table}', 'SeatingController@destroyTable')
                ->name('venues.seating.tables.destroy')
                ->middleware('permission:restaurants.manage,restaurants.edit');

            Route::get('venues/{restaurant}/menu', 'menu')
                ->name('venues.menu')
                ->middleware('permission:menu.manage,menu.view,menu.category.manage,menu.category.sort,menu.item.manage,menu.item.sort,menu.options.manage,menu.options.sort,menu.image.manage,menu.image.sort');


            // مدیریت منو - فقط برای صاحب و حسابدار
            Route::post('venues/{restaurant}/add-category', 'addCategory')
                ->name('venues.addCategory')
                ->middleware('permission:menu.manage,menu.category.manage');

            Route::post('venues/{restaurant}/update-category', 'updateCategory')
                ->name('venues.updateCategory')
                ->middleware('permission:menu.manage,menu.category.manage');

            Route::post('venues/{restaurant}/delete-category', 'deleteCategory')
                ->name('venues.deleteCategory')
                ->middleware('permission:menu.manage,menu.category.manage');

            Route::post('venues/{restaurant}/reorder-category', 'reorderCategory')
                ->name('venues.reorderCategory')
                ->middleware('permission:menu.manage,menu.category.sort');

            Route::post('venues/{restaurant}/add-sub-category', 'addSubCategory')->name('venues.addSubCategory')
                ->middleware('permission:menu.manage,menu.category.manage');

            Route::post('venues/{restaurant}/update-sub-category', 'updateSubCategory')->name('venues.updateSubCategory')
                ->middleware('permission:menu.manage,menu.category.manage');

            Route::post('venues/{restaurant}/add-menu-item', 'addMenuItem')->name('venues.addMenuItem')
                ->middleware('permission:menu.manage,menu.item.manage');

            Route::post('venues/{restaurant}/update-menu-item', 'updateMenuItem')->name('venues.updateMenuItem')
                ->middleware('permission:menu.manage,menu.item.manage');

            Route::post('venues/{restaurant}/delete-menu-item', 'deleteMenuItem')->name('venues.deleteMenuItem')
                ->middleware('permission:menu.manage,menu.item.manage');

            Route::post('venues/{restaurant}/duplicate-menu-item', 'duplicateMenuItem')->name('venues.duplicateMenuItem')
                ->middleware('permission:menu.manage,menu.item.manage');

            Route::post('venues/{restaurant}/reorder-menu-item', 'reorderMenuItem')->name('venues.reorderMenuItem')
                ->middleware('permission:menu.manage,menu.item.sort');

            Route::get('venues/{restaurant}/menu/{menu}/extras', 'menuItemExtras')->name('venues.menuItemExtras')
                ->middleware('permission:menu.manage,menu.options.manage,menu.options.sort');
            Route::post('venues/{restaurant}/menu/{menu}/extras', 'menuAddExtra')->name('venues.menuAddExtraFallback')
                ->middleware('permission:menu.manage,menu.options.manage');


            Route::post('venues/{restaurant}/menu/{menu}/extras/add-variant-option', 'menuAddVariantOption')->name('venues.menuAddVariantOption')
                ->middleware('permission:menu.manage,menu.options.manage');

            Route::post('venues/{restaurant}/menu/{menu}/extras/update-variant-option', 'menuUpdateVariantOption')->name('venues.menuUpdateVariantOption')
                ->middleware('permission:menu.manage,menu.options.manage');

            Route::post('venues/{restaurant}/menu/{menu}/extras/delete-variant-option', 'menuDeleteVariantOption')->name('venues.menuDeleteVariantOption')
                ->middleware('permission:menu.manage,menu.options.manage');

            Route::post('venues/{restaurant}/menu/{menu}/extras/reorder-variant-option', 'menuReorderVariantOption')->name('venues.menuReorderVariantOption')
                ->middleware('permission:menu.manage,menu.options.sort');


            Route::post('venues/{restaurant}/menu/{menu}/extras/add-variant', 'menuAddVariant')->name('venues.menuAddVariant')
                ->middleware('permission:menu.manage,menu.options.manage');

            Route::post('venues/{restaurant}/menu/{menu}/extras/update-variant', 'menuUpdateVariant')->name('venues.menuUpdateVariant')
                ->middleware('permission:menu.manage,menu.options.manage');

            Route::post('venues/{restaurant}/menu/{menu}/extras/delete-variant', 'menuDeleteVariant')->name('venues.menuDeleteVariant')
                ->middleware('permission:menu.manage,menu.options.manage');

            Route::post('venues/{restaurant}/menu/{menu}/extras/reorder-variant', 'menuReorderVariant')->name('venues.menuReorderVariant')
                ->middleware('permission:menu.manage,menu.options.sort');

            Route::post('venues/{restaurant}/menu/{menu}/extras/generate-variants', 'menuGenerateVariants')->name('venues.menuGenerateVariants')
                ->middleware('permission:menu.manage,menu.options.manage');

            Route::post('venues/{restaurant}/menu/{menu}/extras/update-pricing-mode', 'menuUpdateVariantPricingMode')->name('venues.menuUpdateVariantPricingMode')
                ->middleware('permission:menu.manage,menu.options.manage');

            Route::post('venues/{restaurant}/menu/{menu}/extras/bulk-update-variants', 'menuBulkUpdateVariants')->name('venues.menuBulkUpdateVariants')
                ->middleware('permission:menu.manage,menu.options.manage');

            Route::post('venues/{restaurant}/menu/{menu}/extras/add-extra-group', 'menuAddExtraGroup')->name('venues.menuAddExtraGroup')
                ->middleware('permission:menu.manage,menu.options.manage');

            Route::post('venues/{restaurant}/menu/{menu}/extras/update-extra-group', 'menuUpdateExtraGroup')->name('venues.menuUpdateExtraGroup')
                ->middleware('permission:menu.manage,menu.options.manage');

            Route::post('venues/{restaurant}/menu/{menu}/extras/delete-extra-group', 'menuDeleteExtraGroup')->name('venues.menuDeleteExtraGroup')
                ->middleware('permission:menu.manage,menu.options.manage');

            Route::post('venues/{restaurant}/menu/{menu}/extras/reorder-extra-group', 'menuReorderExtraGroup')->name('venues.menuReorderExtraGroup')
                ->middleware('permission:menu.manage,menu.options.sort');


            Route::post('venues/{restaurant}/menu/{menu}/extras/add-extra', 'menuAddExtra')->name('venues.menuAddExtra')
                ->middleware('permission:menu.manage,menu.options.manage');

            Route::post('venues/{restaurant}/menu/{menu}/extras/update-extra', 'menuUpdateExtra')->name('venues.menuUpdateExtra')
                ->middleware('permission:menu.manage,menu.options.manage');

            Route::post('venues/{restaurant}/menu/{menu}/extras/delete-extra', 'menuDeleteExtra')->name('venues.menuDeleteExtra')
                ->middleware('permission:menu.manage,menu.options.manage');

            Route::post('venues/{restaurant}/menu/{menu}/extras/reorder-extra', 'menuReorderExtra')->name('venues.menuReorderExtra')
                ->middleware('permission:menu.manage,menu.options.sort');


            Route::post('venues/{restaurant}/add-image-menu-item', 'addImageMenuItem')->name('venues.addImageMenuItem')
                ->middleware('permission:menu.manage,menu.image.manage');

            Route::post('venues/{restaurant}/update-image-menu-item', 'updateImageMenuItem')->name('venues.updateImageMenuItem')
                ->middleware('permission:menu.manage,menu.image.manage');

            Route::post('venues/{restaurant}/delete-image-menu-item', 'deleteImageMenuItem')->name('venues.deleteImageMenuItem')
                ->middleware('permission:menu.manage,menu.image.manage');

            Route::post('venues/{restaurant}/reorder-image-menu-item', 'reorderImageMenuItem')->name('venues.reorderImageMenuItem')
                ->middleware('permission:menu.manage,menu.image.sort');


            Route::get('orders/history/{restaurant?}', 'orderHistory')->name('venues.ordersHistory')
                ->middleware('permission:orders.view,orders.history.view');

            Route::get('orders/{restaurant?}', 'orders')->name('venues.orders')
                ->middleware('permission:orders.view');

            Route::post('order/{order}/complete', 'completeOrder')->name('venues.completeOrder')
                ->middleware('permission:orders.manage,orders.status.manage');

            Route::post('order/{order}/delete', 'deleteOrder')->name('venues.deleteOrder')
                ->middleware('permission:orders.manage,orders.delete');

            Route::post('order/{order}/update', 'updateOrder')->name('venues.updateOrder')
                ->middleware('permission:orders.manage,orders.edit');

            Route::post('venues/{restaurant}/orders/create', 'createOrder')->name('venues.createOrder')
                ->middleware('permission:orders.manage,orders.edit');

            Route::get('order/{order}/invoice', 'orderInvoice')->name('venues.orderInvoice')
                ->middleware('permission:orders.view');

            Route::get('venues/{restaurant}/order-menu-items', 'orderMenuItems')->name('venues.orderMenuItems')
                ->middleware('permission:orders.view');

            Route::get('venues/{restaurant}/order-customers', 'orderCustomerSuggest')->name('venues.orderCustomerSuggest')
                ->middleware('permission:orders.view,orders.manage,orders.edit');

            // مدیریت انبارداری

            Route::post('{restaurant}/menus/reorderImage', 'reorderImageMenuItem')->name('venues.reorderImageMenu')
                ->middleware('permission:menu.manage,menu.image.sort');

            /* مدیریت انبارداری */
            Route::get('restaurant/{restaurant}/inventory', 'InventoryController@index')->name('inventory.index')
                ->middleware('permission:inventory.manage,inventory.view,inventory.ingredients.manage,inventory.stock.manage,inventory.report.view');
            Route::get('inventory', 'InventoryController@selectRestaurant')->name('inventory.select')
                ->middleware('permission:inventory.manage,inventory.view,inventory.ingredients.manage,inventory.stock.manage,inventory.report.view');
            Route::post('restaurant/{restaurant}/inventory/ingredient', 'InventoryController@addIngredient')->name('inventory.addIngredient')
                ->middleware('permission:inventory.manage,inventory.ingredients.manage');
            Route::put('restaurant/{restaurant}/inventory/ingredient', 'InventoryController@updateIngredient')->name('inventory.updateIngredient')
                ->middleware('permission:inventory.manage,inventory.ingredients.manage');
            Route::delete('restaurant/{restaurant}/inventory/ingredient/{ingredient}', 'InventoryController@deleteIngredient')->name('inventory.deleteIngredient')
                ->middleware('permission:inventory.manage,inventory.ingredients.manage');
            Route::post('restaurant/{restaurant}/inventory/ingredient/restock', 'InventoryController@restockIngredient')->name('inventory.restockIngredient')
                ->middleware('permission:inventory.manage,inventory.ingredients.manage,inventory.stock.manage');

            Route::get('restaurant/{restaurant}/inventory/menu/{menu}', 'InventoryController@manageMenuIngredients')->name('inventory.manageMenuIngredients')
                ->middleware('permission:inventory.manage,inventory.stock.manage');
            Route::post('restaurant/{restaurant}/inventory/menu/{menu}', 'InventoryController@updateMenuIngredients')->name('inventory.updateMenuIngredients')
                ->middleware('permission:inventory.manage,inventory.stock.manage');
            Route::post('restaurant/{restaurant}/inventory/menu-stock', 'InventoryController@updateMenuStock')->name('inventory.updateMenuStock')
                ->middleware('permission:inventory.manage,inventory.stock.manage');

            Route::get('restaurant/{restaurant}/inventory/report', 'InventoryController@report')->name('inventory.report')
                ->middleware('permission:inventory.manage,inventory.report.view');

            Route::get('heartbeat', 'heartbeat')->name('venues.heartbeat');

            Route::post('venues/{order}/status/{status}', [PostController::class, 'updateOrderStatus'])->name('venues.updateOrderStatus')
                ->middleware('permission:orders.manage,orders.status.manage');
            Route::post('venues/{order}/payment-tenders', [PostController::class, 'updateOrderPaymentTenders'])->name('venues.updateOrderPaymentTenders')
                ->middleware('permission:orders.manage,orders.status.manage');
            Route::post('venues/{order}/call-customer', [PostController::class, 'callCustomer'])->name('venues.callCustomer')
                ->middleware('permission:orders.manage,orders.call_customer');
            Route::get('orders/alerts/pending', [PostController::class, 'pendingOrderAlerts'])->name('venues.pendingOrderAlerts')
                ->middleware('permission:orders.view');
            Route::get('waiter-calls/pending', [PostController::class, 'pendingWaiterCalls'])->name('venues.pendingWaiterCalls')
                ->middleware('permission:orders.view');
            Route::post('waiter-calls/{waiterCall}/resolve', [PostController::class, 'resolveWaiterCall'])->name('venues.resolveWaiterCall')
                ->middleware('permission:orders.manage,orders.waiter_calls.manage');
        });

        Route::controller('SettingsController')->group(function () {
            Route::get('settings', 'index')->name('settings');

            Route::post('settings/edit-profile', 'editProfile')->name('settings.editProfile');

            Route::post('settings/edit-billing', 'editBilling')->name('settings.editBilling');
        });


        Route::get('otp', 'OtpController@showPhoneForm')->name('user.otp.phone');
        Route::post('otp/send', 'OtpController@sendOtp')->name('user.otp.send');
        Route::get('otp/verify', 'OtpController@showVerifyForm')->name('user.otp.verify');
        Route::post('otp/verify', 'OtpController@verifyOtp')->name('user.otp.verify.submit');
        Route::get('otp/resend', 'OtpController@resendOtp')->name('user.otp.resend');

        // مدیریت تراکنش‌ها - صاحب و حسابدار
        Route::get('transactions', 'TransactionController@index')
            ->name('transactions')
            ->middleware('permission:transactions.view');

        Route::get('invoice/{transaction}', 'TransactionController@invoice')
            ->name('invoice')
            ->middleware('permission:transactions.view');

        // تسویه‌حساب‌ها داخل TransactionController
        Route::get('settlements', 'TransactionController@settlements')
            ->name('settlements')
            ->middleware('permission:settlements.manage,settlements.view');
        Route::get('settlements/create', 'TransactionController@createSettlement')
            ->name('settlements.create')
            ->middleware('permission:settlements.manage,settlements.create');
        Route::post('settlements/store', 'TransactionController@storeSettlement')
            ->name('settlements.store')
            ->middleware('permission:settlements.manage,settlements.create');
        Route::delete('settlement/{settlement}', 'TransactionController@destroySettlement')
            ->name('settlement.destroy')
            ->middleware('permission:settlements.manage,settlements.delete');

        // مسیرهای تایید و رد درخواست تسویه
        Route::post('settlement/{settlement}/approve', 'TransactionController@approveSettlement')
            ->name('settlement.approve')
            ->middleware('permission:settlements.manage,settlements.approve');

        Route::post('settlement/{settlement}/reject', 'TransactionController@rejectSettlement')
            ->name('settlement.reject')
            ->middleware('permission:settlements.manage,settlements.approve');


        Route::get('salary', 'SalaryController@index')
            ->name('salary.index')
            ->middleware('permission:salary.manage');

        Route::post('salary/pay', 'SalaryController@pay')
            ->name('salary.pay')
            ->middleware('permission:salary.manage');

        Route::get('salary/employee', 'SalaryController@employee')
            ->name('salary.employee')
            ->middleware('permission:salary.employee');

        Route::post('salary/settlement/request', 'SalaryController@requestSettlement')
            ->name('salary.settlement.request')
            ->middleware('permission:salary.employee');


        // نمایش لیست اکانت‌های ایجاد شده با پرمیشن‌های مختلف
        Route::get('accountants', 'AccountantController@index')
            ->name('accountants.index')
            ->middleware('permission:staff.manage,staff.users.manage,staff.roles.manage');

        // نمایش فرم ایجاد حسابدار جدید
        Route::get('accountants/create', 'AccountantController@create')
            ->name('accountants.create')
            ->middleware('permission:staff.manage,staff.users.manage');

        // ذخیره حسابدار جدید
        Route::post('accountants/store', 'AccountantController@store')
            ->name('accountants.store')
            ->middleware('permission:staff.manage,staff.users.manage');

        // نمایش فرم ویرایش حسابدار
        Route::get('accountants/{user}/edit', 'AccountantController@edit')
            ->name('accountants.edit')
            ->middleware('permission:staff.manage,staff.users.manage');

        // آپدیت حسابدار
        Route::put('accountants/{user}', 'AccountantController@update')
            ->name('accountants.update')
            ->middleware('permission:staff.manage,staff.users.manage');

        // حذف حسابدار
        Route::delete('accountants/{user}', 'AccountantController@destroy')
            ->name('accountants.destroy')
            ->middleware('permission:staff.manage,staff.users.manage');

        Route::resource('roles', 'RoleController')
            ->except(['show'])
            ->middleware('permission:staff.manage,staff.roles.manage');

        Route::get('sms-credit', 'SmsCreditController@index')->name('sms-credit.index')
            ->middleware('permission:sms_credit.manage');
        Route::post('sms-credit/request', 'SmsCreditController@requestCharge')->name('sms-credit.request')
            ->middleware('permission:sms_credit.manage');

        Route::get('sales-boost', 'SalesBoostController@index')->name('sales-boost.index')
            ->middleware('permission:sales_boost.manage');
        Route::get('sales-boost/create', 'SalesBoostController@create')->name('sales-boost.create')
            ->middleware('permission:sales_boost.manage');
        Route::post('sales-boost', 'SalesBoostController@store')->name('sales-boost.store')
            ->middleware('permission:sales_boost.manage');
        Route::post('sales-boost/content', 'SalesBoostController@storeContent')->name('sales-boost.content.store')
            ->middleware('permission:sales_boost.manage');

        Route::get('subscription', 'SubscribeController@index')->name('subscription')
            ->middleware('permission:subscription.manage');

        Route::post('subscription/cancel', 'SubscribeController@cancelSubscription')->name('subscription.cancel')
            ->middleware('permission:subscription.manage');


        Route::controller('CheckoutController')->group(function () {
            Route::get('checkout', 'index')->name('checkout.index')
                ->middleware('permission:subscription.manage');

            Route::post('checkout', 'index')
                ->middleware('permission:subscription.manage');
        });
    });

    /* RESTAURANT PUBLIC ROUTES */
    Route::post('{restaurant}/call-waiter', 'User\PostController@callTheWaiter')->name('restaurant.callTheWaiter');
    Route::post('{restaurant}/send-order', 'User\PostController@sendOrder')->name('restaurant.sendOrder');
    Route::get('{restaurant}/seating-tables', 'User\SeatingController@publicTables')->name('restaurant.seatingTables');
    Route::get('map/reverse', 'Api\MapIrController@reverse')->name('map.reverse');
    Route::get('map/search', 'Api\MapIrController@search')->name('map.search');
    Route::get('map/tiles/{z}/{x}/{y}.png', 'Api\MapIrController@tile')->name('map.tiles');

    /* Order OTP Routes */
    Route::post('order/otp/send', 'User\PostController@sendOrderOtp')->name('order.otp.send');
    Route::post('order/otp/verify', 'User\PostController@verifyOrderOtp')->name('order.otp.verify');
    Route::get('order/phone/trust', 'User\PostController@orderPhoneTrust')->name('order.phone.trust');
    Route::post('order/phone/forget', 'User\PostController@forgetOrderPhoneTrust')->name('order.phone.forget');

    /* Public loyalty (QR menu) */
    Route::get('loyalty/wallet', [LoyaltyController::class, 'wallet'])->name('loyalty.wallet.public');
    Route::get('loyalty/profile', [LoyaltyController::class, 'profile'])->name('loyalty.profile.public');
    Route::post('loyalty/preview', [LoyaltyController::class, 'preview'])->name('loyalty.preview.public');
    
    Route::get('payment/{transaction}', 'User\PaymentController@index')->name('payment.index');
    Route::get('payment/{transaction}', 'User\PaymentController@payWithZarinpal')->name('payment.payWithZarinpal');
    Route::get('payment/zarinpal/callback', 'User\PaymentController@zarinpalCallback')->name('payment.zarinpal.callback');
    Route::get('{locale}/payment/zarinpal/callback', function ($locale) {
        $queryString = http_build_query(request()->query());
        $redirectUrl = url('payment/zarinpal/callback');
        if (!empty($queryString)) {
            $redirectUrl .= '?' . $queryString;
        }
        return redirect()->away($redirectUrl);
    })->where('locale', '[a-zA-Z]{2}')
        ->name('payment.zarinpal.callback.localized');
    Route::get('payment/success/{transaction}', 'User\PaymentController@success')->name('payment.success');
    Route::get('payment/failed/{transaction}', 'User\PaymentController@failed')->name('payment.failed');
    Route::get('payment/cancel/{transaction}', 'User\PaymentController@cancel')->name('payment.cancel');

    /* PAYMENT ROUTES */
    Route::any('ipn/{gateway}', 'User\PaymentMethods\PaymentController@ipn')->name('ipn');
    Route::post('webhook/{gateway}', 'User\PaymentMethods\PaymentController@webhook')->name('webhook');

    /* ADMIN ROUTES */
    Route::name('admin.')->prefix(admin_url())->namespace('Admin')->middleware(['admin', 'demo'])->group(function () {

        Route::redirect('/', 'admin/dashboard');

        Route::get('/dashboard', 'DashboardController@index')->name('dashboard');

        Route::get('/posts', 'PostController@index')->name('posts.index');
        Route::post('posts.delete', 'PostController@delete')->name('posts.delete');

        Route::resource('allergies', 'AllergyController');
        Route::post('allergies.delete', 'AllergyController@delete')->name('allergies.delete');
        Route::post('allergies.reorder', 'AllergyController@reorder')->name('allergies.reorder');

        Route::controller('NotificationController')->group(function () {
            Route::get('/notifications', 'index')->name('notifications.index');
            Route::get('notifications/view/{id}', 'view')->name('notifications.view');
            Route::get('notifications/markasread', 'markAsRead')->name('notifications.markasread');
            Route::delete('notifications/deleteallread', 'deleteAllRead')->name('notifications.deleteallread');
        });

        Route::controller('UserController')->group(function () {
            Route::post('users/delete', 'delete')->name('users.delete');
            Route::delete('users/{user}/edit/delete/avatar', 'deleteAvatar')->name('users.deleteAvatar');
            Route::post('users/{user}/edit/sentmail', 'sendMail')->name('users.sendmail');
            Route::get('users/{user}/edit/password', 'password')->name('users.password');
            Route::post('users/{user}/edit/password', 'updatePassword')->name('users.password.update');
            Route::post('users/{user}/edit/updateplan', 'updatePlan')->name('users.plan');
            Route::post('users/{user}/login', 'loginAsUser')->name('users.login');
            Route::post('users/{user}/reset-operational-data', 'resetOperationalData')->name('users.resetOperationalData');
        });
        Route::resource('users', 'UserController');

        Route::controller('TemplateController')->group(function () {
            Route::get('/templates', 'index')->name('templates.index');
            Route::post('/templates', 'templatesActive')->name('templates.active');
        });

        Route::controller('MenuTemplateController')->group(function () {
            Route::get('/menu-templates', 'index')->name('menu-templates.index');
            Route::post('/menu-templates/preview', 'updatePreview')->name('menu-templates.preview');
            Route::post('/menu-templates/preview/delete', 'deletePreview')->name('menu-templates.preview.delete');
        });

        Route::resource('taxes', 'TaxController');
        Route::post('taxes.delete', 'TaxController@delete')->name('taxes.delete');

        Route::resource('transactions', 'TransactionController');
        Route::post('transactions.delete', 'TransactionController@delete')->name('transactions.delete');
        Route::get('settlements', 'TransactionController@settlementRequests')
            ->name('transactions.settlements');
        Route::post('transactions/{settlement}/approve', 'TransactionController@approveSettlement')->name('transactions.approve');
        Route::post('transactions/{settlement}/reject', 'TransactionController@rejectSettlement')->name('transactions.reject');


        Route::get('salary/requests', 'SalaryController@index')->name('salary.index');
        Route::post('salary/{transaction}/approve', 'SalaryController@approve')->name('salary.approve');
        Route::post('salary/{transaction}/reject', 'SalaryController@reject')->name('salary.reject');
        Route::get('salary/history', 'SalaryController@history')->name('salary.history');

        Route::get('sales-rep-withdrawals', 'SalesRepWithdrawalController@index')->name('sales-rep-withdrawals.index');
        Route::post('sales-rep-withdrawals/{withdrawal}/approve', 'SalesRepWithdrawalController@approve')->name('sales-rep-withdrawals.approve');
        Route::post('sales-rep-withdrawals/{withdrawal}/reject', 'SalesRepWithdrawalController@reject')->name('sales-rep-withdrawals.reject');


        Route::resource('plans', 'PlanController');
        Route::post('plans.delete', 'PlanController@delete')->name('plans.delete');
        Route::post('plans.reorder', 'PlanController@reorder')->name('plans.reorder');

        Route::get('demo-requests', 'DemoRequestController@index')->name('demo-requests.index');
        Route::get('demo-requests/{demoRequest}', 'DemoRequestController@show')->name('demo-requests.show');
        Route::post('demo-requests/{demoRequest}/status', 'DemoRequestController@updateStatus')->name('demo-requests.status');
        Route::post('demo-requests/{demoRequest}/done', 'DemoRequestController@markDone')->name('demo-requests.done');
        Route::delete('demo-requests/{demoRequest}', 'DemoRequestController@destroy')->name('demo-requests.destroy');

        Route::get('sms-credit-packages', 'SmsCreditPackageController@index')->name('sms-credit-packages.index');
        Route::get('sms-credit-packages/create', 'SmsCreditPackageController@create')->name('sms-credit-packages.create');
        Route::post('sms-credit-packages', 'SmsCreditPackageController@store')->name('sms-credit-packages.store');
        Route::get('sms-credit-packages/{smsCreditPackage}/edit', 'SmsCreditPackageController@edit')->name('sms-credit-packages.edit');
        Route::put('sms-credit-packages/{smsCreditPackage}', 'SmsCreditPackageController@update')->name('sms-credit-packages.update');
        Route::post('sms-credit-packages.delete', 'SmsCreditPackageController@delete')->name('sms-credit-packages.delete');
        Route::post('sms-credit-packages.reorder', 'SmsCreditPackageController@reorder')->name('sms-credit-packages.reorder');

        Route::get('sms-charge-requests', 'SmsChargeRequestController@index')->name('sms-charge-requests.index');
        Route::post('sms-charge-requests/{smsChargeRequest}/approve', 'SmsChargeRequestController@approve')->name('sms-charge-requests.approve');
        Route::post('sms-charge-requests/{smsChargeRequest}/reject', 'SmsChargeRequestController@reject')->name('sms-charge-requests.reject');
        Route::delete('sms-charge-requests/{smsChargeRequest}', 'SmsChargeRequestController@destroy')->name('sms-charge-requests.destroy');

        Route::prefix('sales-boost')->name('sales-boost.')->group(function () {
            Route::get('requests', [\App\Http\Controllers\Admin\SalesBoostController::class, 'requests'])->name('requests');
            Route::get('requests/{salesBoostRequest}', [\App\Http\Controllers\Admin\SalesBoostController::class, 'show'])->name('requests.show');
            Route::post('requests/{salesBoostRequest}/status', [\App\Http\Controllers\Admin\SalesBoostController::class, 'updateStatus'])->name('requests.status');
            Route::get('settings', [\App\Http\Controllers\Admin\SalesBoostController::class, 'settings'])->name('settings');
            Route::put('settings', [\App\Http\Controllers\Admin\SalesBoostController::class, 'updateSettings'])->name('settings.update');
        });

        Route::get('customer-success', 'CustomerSuccessController@index')->name('customer-success.index');
        Route::get('customer-success/{post}', 'CustomerSuccessController@show')->name('customer-success.show');
        Route::get('customer-success/{post}/export', 'CustomerSuccessController@export')->name('customer-success.export');
        Route::post('customer-success/{post}/rebuild', 'CustomerSuccessController@rebuild')->name('customer-success.rebuild');
        Route::post('customer-success/{post}/actions', 'CustomerSuccessController@storeAction')->name('customer-success.actions.store');

        Route::resource('planoption', 'PlanOptionController');
        Route::post('planoption.delete', 'PlanOptionController@delete')->name('planoption.delete');
        Route::post('planoption.reorder', 'PlanOptionController@reorder')->name('planoption.reorder');

        Route::resource('coupons', 'CouponController');
        Route::post('coupons.delete', 'CouponController@delete')->name('coupons.delete');

        Route::resource('testimonials', 'TestimonialController');
        Route::post('testimonials.delete', 'TestimonialController@delete')->name('testimonials.delete');

        Route::resource('advertisements', 'AdsController');

        Route::resource('pages', 'PageController');

        Route::resource('faqs', 'FaqController');

        Route::controller('PaymentGatewayController')->group(function () {
            Route::get('/payment-gateways', 'index')->name('gateways.index');
            Route::get('payment-gateways/{gateway}/edit', 'edit')->name('gateways.edit');
            Route::post('payment-gateways/{gateway}', 'update')->name('gateways.update');
        });

        Route::controller('EmailTemplateController')->group(function () {
            Route::get('/email-templates', 'index')->name('mailtemplates.index');
            Route::post('email-templates/update', 'update')->name('mailtemplates.update');
        });

        Route::resource('subscriber', 'SubscriberController');

        Route::controller('LanguageController')->group(function () {
            Route::post('languages/reorder', 'reorder')->name('languages.reorder');
            Route::get('languages/translate/{code}', 'translate')->name('languages.translates');
            Route::post('languages/{language}/translate', 'translateUpdate')->name('languages.translates.update');
        });
        Route::resource('languages', 'LanguageController');

        Route::get('settings', 'SettingsController@index')->name('settings.index');
        Route::post('settings', 'SettingsController@update')->name('settings.update');

        Route::resource('blogs', 'BlogController');
        Route::post('blog/delete', 'BlogController@delete')->name('blogs.delete');

        Route::resource('blog/categories', 'BlogCategoryController')->names('blog.category');
        Route::post('blog/categories/reorder', 'BlogCategoryController@reorder')->name('blog.category.reorder');
        Route::post('blog/categories/delete', 'BlogCategoryController@delete')->name('blog.category.delete');

        Route::get('blog/comments', 'BlogCommentController@index')->name('blog.comments.index');
        Route::post('blog/comments/delete', 'BlogCommentController@delete')->name('blog.comments.delete');
        Route::post('blog/comments/{id}/approve', 'BlogCommentController@approve')->name('blog.comments.approve');

        Route::resource('plugins', 'PluginsController');
        Route::post('plugin/{id}/enable', 'PluginsController@enable')->name('plugins.enable');
        Route::post('plugin/{id}/disable', 'PluginsController@disable')->name('plugins.disable');
    });
});

/* POST PAGE VIEW */
Route::get('restaurant/{slug}/{slug_title?}', [PostController::class, 'publicView'])->name('publicView.legacy'); // for old urls
Route::get('{slug}', [PostController::class, 'publicView'])
    ->where('slug', '^(?!api(?:/|$)).*')
    ->name('publicView');
