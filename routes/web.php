<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/dashboard', [\App\Http\Controllers\CustomerInsightsController::class, 'dashboard'])->middleware(['auth', 'verified', 'staff.access'])->name('dashboard');

Route::middleware(['auth', 'staff.access'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::post('categories/reorder', [\App\Http\Controllers\CategoryController::class, 'reorder'])->name('categories.reorder');
    Route::patch('categories/{category}/toggle-show', [\App\Http\Controllers\CategoryController::class, 'toggleShow'])->name('categories.toggle-show');
    Route::resource('categories', \App\Http\Controllers\CategoryController::class);
    Route::post('brands/reorder', [\App\Http\Controllers\BrandController::class, 'reorder'])->name('brands.reorder');
    Route::resource('brands', \App\Http\Controllers\BrandController::class);
    Route::post('collections/reorder', [\App\Http\Controllers\CollectionController::class, 'reorder'])->name('collections.reorder');
    Route::resource('collections', \App\Http\Controllers\CollectionController::class);
    Route::get('products/export', [\App\Http\Controllers\ProductController::class, 'export'])->middleware('role:admin')->name('products.export');
    Route::get('products/label-items', [\App\Http\Controllers\StockLabelController::class, 'index'])->middleware('role:admin,manager')->name('products.label-items');
    Route::post('products/labels', \App\Http\Controllers\StockLabelController::class)->middleware('role:admin,manager')->name('products.labels');
    Route::post('products/presigned-url', [\App\Http\Controllers\ProductController::class, 'presignedUrl'])->name('products.presigned-url');
    Route::post('products/import', [\App\Http\Controllers\ProductController::class, 'import'])->middleware('role:admin')->name('products.import');
    Route::get('products/imports/{watchImport}', [\App\Http\Controllers\ProductController::class, 'importStatus'])->middleware('role:admin')->name('products.imports.status');
    Route::patch('products/imports/{watchImport}/dismiss', [\App\Http\Controllers\ProductController::class, 'dismissImport'])->middleware('role:admin')->name('products.imports.dismiss');
    Route::resource('products', \App\Http\Controllers\ProductController::class);
    Route::post('/products/{product}/items', [\App\Http\Controllers\ProductItemController::class, 'store'])->name('products.items.store');
    Route::put('/items/{item}', [\App\Http\Controllers\ProductItemController::class, 'update'])->name('items.update');
    Route::delete('/items/{item}', [\App\Http\Controllers\ProductItemController::class, 'destroy'])->name('items.destroy');
    Route::get('wallet', [\App\Http\Controllers\WalletController::class, 'index'])->name('wallet.index');
    Route::get('wallet/export', [\App\Http\Controllers\WalletController::class, 'export'])->middleware('role:admin')->name('wallet.export');
    Route::post('wallet/transactions', [\App\Http\Controllers\WalletController::class, 'storeTransaction'])->name('wallet.transactions.store');
    Route::put('wallet/transactions/{walletTransaction}', [\App\Http\Controllers\WalletController::class, 'updateTransaction'])->name('wallet.transactions.update');
    Route::delete('wallet/transactions/{walletTransaction}', [\App\Http\Controllers\WalletController::class, 'destroyTransaction'])->name('wallet.transactions.destroy');
    Route::get('wallet/transactions/{walletTransaction}/attachment', [\App\Http\Controllers\WalletController::class, 'attachment'])->name('wallet.transactions.attachment');

    // Staff and manager access to inventory management is blocked by staff.access.
    Route::resource('banners', \App\Http\Controllers\BannerController::class);

    Route::get('pre-orders/export', [\App\Http\Controllers\PreOrderController::class, 'export'])->middleware('role:admin')->name('pre-orders.export');
    Route::resource('pre-orders', \App\Http\Controllers\PreOrderController::class)->only(['index', 'store', 'update']);
    Route::post('pre-orders/{preOrder}/files/presign', [\App\Http\Controllers\PreOrderAttachmentController::class, 'presign'])->middleware('throttle:60,1')->name('pre-orders.files.presign');
    Route::post('pre-orders/{preOrder}/files/{attachment}/complete', [\App\Http\Controllers\PreOrderAttachmentController::class, 'complete'])->name('pre-orders.files.complete');
    Route::get('pre-orders/{preOrder}/files/{attachment}', [\App\Http\Controllers\PreOrderAttachmentController::class, 'download'])->name('pre-orders.files.download');
    // Admin Only Routes
    Route::middleware(['role:admin'])->group(function () {
        Route::resource('users', \App\Http\Controllers\UserController::class);
        Route::resource('customer-groups', \App\Http\Controllers\CustomerGroupController::class);
        Route::resource('banners', \App\Http\Controllers\BannerController::class);
        Route::resource('top-level-discounts', \App\Http\Controllers\TopLevelDiscountController::class);
        Route::get('settings', [\App\Http\Controllers\SettingController::class, 'index'])->name('settings.index');
        Route::put('settings', [\App\Http\Controllers\SettingController::class, 'update'])->name('settings.update');
        Route::patch('low-stock-notifications/{lowStockNotification}', [\App\Http\Controllers\LowStockNotificationController::class, 'update'])->name('low-stock-notifications.update');
    });

    // Admin + Manager Routes
    Route::get('low-stock-notifications', [\App\Http\Controllers\LowStockNotificationController::class, 'index'])->middleware('role:admin,manager,staff')->name('low-stock-notifications.index');
    Route::middleware(['role:admin,manager'])->group(function () {
        Route::post('articles/upload-image', [\App\Http\Controllers\ArticleController::class, 'uploadImage'])->name('articles.upload-image');
        Route::resource('articles', \App\Http\Controllers\ArticleController::class);
        Route::get('attendance/export', [\App\Http\Controllers\AttendanceController::class, 'export'])->middleware('role:admin')->name('attendance.export');
        Route::resource('attendance', \App\Http\Controllers\AttendanceController::class)
            ->only(['index', 'store', 'update', 'destroy']);
    });

    // Shared Routes (Staff & Admin)
    Route::get('customers/leaderboard', [\App\Http\Controllers\CustomerInsightsController::class, 'index'])->middleware('role:admin')->name('customers.leaderboard');
    Route::resource('customers', \App\Http\Controllers\CustomerController::class);

    Route::post('/pos/customers', [\App\Http\Controllers\PosCustomerController::class, 'store'])->name('pos.customers.store');
    Route::patch('/pos/customers/{customer}/promote', [\App\Http\Controllers\PosCustomerController::class, 'promote'])->name('pos.customers.promote');

    Route::get('/pos', [\App\Http\Controllers\POSController::class, 'index'])->name('pos.index');
    Route::get('/pos/products', [\App\Http\Controllers\POSController::class, 'products'])->name('pos.products');
    Route::get('/pos/products/scan', [\App\Http\Controllers\POSController::class, 'scan'])->name('pos.products.scan');
    Route::get('/pos/products/{product}/available-items', [\App\Http\Controllers\POSController::class, 'availableItems'])->name('pos.products.available-items');
    Route::post('/pos/checkout', [\App\Http\Controllers\POSController::class, 'checkout'])->name('pos.checkout');
    Route::put('/pos/orders/{order}', [\App\Http\Controllers\POSController::class, 'update'])->name('pos.orders.update');

    Route::get('orders/summary', [\App\Http\Controllers\OrderController::class, 'summary'])->name('orders.summary');
    Route::get('orders/export', [\App\Http\Controllers\OrderController::class, 'export'])->middleware('role:admin')->name('orders.export');
    Route::get('sales/analytics', \App\Http\Controllers\SalesAnalyticsController::class)->name('sales.analytics');
    Route::resource('watch-services', \App\Http\Controllers\WatchServiceController::class)
        ->only(['index', 'store', 'show', 'update'])->middleware('role:admin,manager,staff');
    Route::delete('watch-services/{watch_service}', [\App\Http\Controllers\WatchServiceController::class, 'destroy'])->middleware('role:admin')->name('watch-services.destroy');
    Route::post('watch-services/{watch_service}/expenses', [\App\Http\Controllers\WatchServiceController::class, 'expense'])->middleware('role:admin,manager,staff')->name('watch-services.expenses.store');
    Route::patch('watch-services/{watch_service}/expenses/{expense}/void', [\App\Http\Controllers\WatchServiceController::class, 'voidExpense'])->middleware('role:admin,manager,staff')->name('watch-services.expenses.void');
    Route::get('orders/{order}/history', \App\Http\Controllers\OrderHistoryController::class)->name('orders.history');
    Route::resource('orders', \App\Http\Controllers\OrderController::class)->only(['index', 'show']);
    Route::post('orders/{order}/files/presign', [\App\Http\Controllers\OrderAttachmentController::class, 'presign'])->middleware('throttle:60,1')->name('orders.files.presign');
    Route::post('orders/{order}/files/{attachment}/complete', [\App\Http\Controllers\OrderAttachmentController::class, 'complete'])->name('orders.files.complete');
    Route::get('orders/{order}/files/{attachment}', [\App\Http\Controllers\OrderAttachmentController::class, 'download'])->name('orders.files.download');
    Route::post('orders/{order}/approve', [\App\Http\Controllers\OrderController::class, 'approve'])->name('orders.approve');
    Route::post('orders/{order}/cancel', [\App\Http\Controllers\OrderController::class, 'cancel'])->name('orders.cancel');
});

require __DIR__.'/auth.php';

// Accessory administration; public consumers use the API routes.
Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('accessories', [\App\Http\Controllers\AccessoryController::class, 'index'])->name('accessories.index');
    Route::post('accessories', [\App\Http\Controllers\AccessoryController::class, 'store'])->name('accessories.store');
    Route::get('accessories/{accessory}', [\App\Http\Controllers\AccessoryController::class, 'show'])->name('accessories.show');
    Route::put('accessories/{accessory}', [\App\Http\Controllers\AccessoryController::class, 'update'])->name('accessories.update');
    Route::post('accessories/{accessory}/labels', [\App\Http\Controllers\AccessoryController::class, 'labels'])->name('accessories.labels');
    Route::post('accessories/{accessory}/stock', [\App\Http\Controllers\AccessoryController::class, 'stock'])->name('accessories.stock');
    Route::post('accessory-types', [\App\Http\Controllers\AccessoryController::class, 'saveType'])->name('accessory-types.store');
    Route::put('accessory-types/{type}', [\App\Http\Controllers\AccessoryController::class, 'saveType'])->name('accessory-types.update');
});
