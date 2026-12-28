<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Store\CheckoutController;
use App\Http\Controllers\Store\PaymentController;
use App\Http\Controllers\Store\ShopController;
use App\Http\Controllers\Store\WebhookController;
use Illuminate\Support\Facades\Route;

/* ---------------- Storefront ---------------- */
Route::middleware('pagecache')->group(function () {
    Route::get('/', [ShopController::class, 'home'])->name('home');
    Route::get('/c/{slug}', [ShopController::class, 'category'])->name('category');
    Route::get('/p/{slug}', [ShopController::class, 'product'])->name('product');
    Route::get('/page/{slug}', [ShopController::class, 'page'])->name('page');
});
Route::get('/search', [ShopController::class, 'search'])->name('search');
Route::get('/track', [ShopController::class, 'track'])->name('track');
Route::get('/cart', [CheckoutController::class, 'cart'])->name('cart');
Route::get('/wishlist', [CheckoutController::class, 'wishlist'])->name('wishlist');
Route::get('/checkout', [CheckoutController::class, 'checkout'])->name('checkout');
Route::get('/order/success/{number}', [CheckoutController::class, 'success'])->name('order.success')->middleware('signed');
Route::get('/account', [CheckoutController::class, 'account'])->name('account');
Route::post('/account/logout', [CheckoutController::class, 'logout'])->name('account.logout');
Route::get('/sitemap.xml', [ShopController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [ShopController::class, 'robots']);

Route::prefix('api/v1')->middleware('throttle:shop-api')->group(function () {
    Route::post('/cart/validate', [CheckoutController::class, 'validateCart']);
    Route::get('/cards', [CheckoutController::class, 'cards']);
    Route::post('/coupon/apply', [CheckoutController::class, 'coupon']);
    Route::post('/otp/send', [CheckoutController::class, 'sendOtp'])->middleware('throttle:otp');
    Route::post('/otp/verify', [CheckoutController::class, 'verifyOtp'])->middleware('throttle:otp');
    Route::post('/checkout', [CheckoutController::class, 'place'])->middleware('throttle:checkout');
    Route::post('/checkout/incomplete', [CheckoutController::class, 'incomplete']);
    Route::post('/newsletter', [CheckoutController::class, 'newsletter']);
});

Route::prefix('payment/sslcommerz')->name('payment.ssl.')->group(function () {
    Route::match(['get', 'post'], '/success', [PaymentController::class, 'success'])->name('success');
    Route::match(['get', 'post'], '/fail', [PaymentController::class, 'fail'])->name('fail');
    Route::match(['get', 'post'], '/cancel', [PaymentController::class, 'cancel'])->name('cancel');
    Route::post('/ipn', [PaymentController::class, 'ipn'])->name('ipn');
});
Route::post('/webhook/{code}', [WebhookController::class, 'handle'])->whereIn('code', ['steadfast', 'pathao', 'redx'])->name('webhook');

/* ---------------- Dashboard (secret path from .env ADMIN_PATH) ---------------- */
Route::prefix(config('shop.admin_path', 'admin'))->name('admin.')->group(function () {
    Route::get('/login', [Admin\AuthController::class, 'show'])->name('login');
    Route::post('/login', [Admin\AuthController::class, 'login'])->middleware('throttle:admin-login');
    Route::post('/logout', [Admin\AuthController::class, 'logout'])->name('logout');

    Route::middleware('admin')->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

        Route::middleware('admin:orders.view')->group(function () {
            Route::get('/orders', [Admin\OrderController::class, 'index'])->name('orders.index');
            Route::get('/orders/create', [Admin\OrderController::class, 'create'])->name('orders.create')->middleware('admin:orders.create');
            Route::post('/orders', [Admin\OrderController::class, 'store'])->name('orders.store')->middleware('admin:orders.create');
            Route::get('/orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
            Route::get('/orders/{order}/invoice', [Admin\OrderController::class, 'invoice'])->name('orders.invoice');
            Route::post('/orders/{order}/status', [Admin\OrderController::class, 'status'])->name('orders.status')->middleware('admin:orders.edit');
            Route::post('/orders/{order}/note', [Admin\OrderController::class, 'note'])->name('orders.note')->middleware('admin:orders.edit');
            Route::post('/orders/{order}/courier', [Admin\OrderController::class, 'courier'])->name('orders.courier')->middleware('admin:courier.assign');
            Route::post('/orders/bulk', [Admin\OrderController::class, 'bulk'])->name('orders.bulk')->middleware('admin:orders.edit');
            Route::post('/shipments/{shipment}/sync', [Admin\OrderController::class, 'sync'])->name('shipments.sync');
            Route::get('/incomplete-orders', [Admin\OrderController::class, 'incomplete'])->name('orders.incomplete');
        });

        Route::middleware('admin:products.view')->group(function () {
            Route::get('/products', [Admin\ProductController::class, 'index'])->name('products.index');
            Route::middleware('admin:products.edit')->prefix('products/import')->name('products.import.')->group(function () {
                Route::get('/', [Admin\ProductImportController::class, 'index'])->name('index');
                Route::get('/template', [Admin\ProductImportController::class, 'template'])->name('template');
                Route::post('/upload', [Admin\ProductImportController::class, 'upload'])->name('upload');
                Route::post('/fetch', [Admin\ProductImportController::class, 'fetchShop'])->name('fetch');
                Route::get('/{token}', [Admin\ProductImportController::class, 'show'])->name('show');
                Route::get('/{token}/csv', [Admin\ProductImportController::class, 'download'])->name('download');
                Route::post('/{token}/run', [Admin\ProductImportController::class, 'run'])->name('run');
            });
            Route::get('/products/create', [Admin\ProductController::class, 'create'])->name('products.create')->middleware('admin:products.edit');
            Route::post('/products', [Admin\ProductController::class, 'store'])->name('products.store')->middleware('admin:products.edit');
            Route::get('/products/{product}/edit', [Admin\ProductController::class, 'edit'])->name('products.edit');
            Route::put('/products/{product}', [Admin\ProductController::class, 'update'])->name('products.update')->middleware('admin:products.edit');
            Route::delete('/products/{product}', [Admin\ProductController::class, 'destroy'])->name('products.destroy')->middleware('admin:products.delete');
        });
        Route::middleware('admin:categories.edit')->group(function () {
            Route::get('/categories', [Admin\CategoryController::class, 'index'])->name('categories.index');
            Route::post('/categories', [Admin\CategoryController::class, 'store'])->name('categories.store');
            Route::put('/categories/{category}', [Admin\CategoryController::class, 'update'])->name('categories.update');
            Route::delete('/categories/{category}', [Admin\CategoryController::class, 'destroy'])->name('categories.destroy');
            Route::post('/categories/reorder', [Admin\CategoryController::class, 'reorder'])->name('categories.reorder');
            Route::post('/categories/{category}/toggle', [Admin\CategoryController::class, 'toggle'])->name('categories.toggle');
        });
        Route::middleware('admin:stock.view')->group(function () {
            Route::get('/stock', [Admin\StockController::class, 'index'])->name('stock.index');
            Route::get('/stock/history', [Admin\StockController::class, 'history'])->name('stock.history');
            Route::post('/stock/adjust', [Admin\StockController::class, 'adjust'])->name('stock.adjust')->middleware('admin:stock.edit');
        });
        Route::middleware('admin:customers.view')->group(function () {
            Route::get('/customers', [Admin\CustomerController::class, 'index'])->name('customers.index');
            Route::post('/customers/{customer}/block', [Admin\CustomerController::class, 'block'])->name('customers.block')->middleware('admin:customers.edit');
        });
        Route::middleware('admin:promotions.edit')->group(function () {
            Route::resource('coupons', Admin\CouponController::class)->except(['show']);
            Route::resource('flash-sales', Admin\FlashSaleController::class)->except(['show']);
        });
        Route::middleware('admin:content.edit')->group(function () {
            Route::resource('banners', Admin\BannerController::class)->except(['show']);
            Route::resource('pages', Admin\PageController::class)->only(['index', 'edit', 'update']);
            Route::get('/home-editor', [Admin\HomeEditorController::class, 'edit'])->name('home.edit');
            Route::get('/home-editor/preview', [Admin\HomeEditorController::class, 'preview'])->name('home.preview');
            Route::get('/home-editor/products', [Admin\HomeEditorController::class, 'products'])->name('home.products');
            Route::post('/home-editor/render', [Admin\HomeEditorController::class, 'render'])->name('home.render');
            Route::post('/home-editor/draft', [Admin\HomeEditorController::class, 'saveDraft'])->name('home.draft');
            Route::post('/home-editor/publish', [Admin\HomeEditorController::class, 'publish'])->name('home.publish');
            Route::post('/home-editor/discard', [Admin\HomeEditorController::class, 'discard'])->name('home.discard');
            Route::post('/home-editor/upload', [Admin\HomeEditorController::class, 'upload'])->name('home.upload');
        });
        Route::get('/reports/profit', [Admin\ReportController::class, 'profit'])->name('reports.profit')->middleware('admin:reports.profit');
        Route::get('/reports/sales', [Admin\ReportController::class, 'sales'])->name('reports.sales')->middleware('admin:reports.sales');
        Route::middleware('admin:settings.edit')->group(function () {
            Route::get('/settings/{group?}', [Admin\SettingController::class, 'edit'])->name('settings.edit');
            Route::post('/settings/{group}', [Admin\SettingController::class, 'update'])->name('settings.update');
            Route::post('/cache/clear', [Admin\SettingController::class, 'clearCache'])->name('cache.clear');
        });
        Route::middleware('admin:staff.manage')->group(function () {
            Route::resource('staff', Admin\StaffController::class)->except(['show']);
        });
    });
});
