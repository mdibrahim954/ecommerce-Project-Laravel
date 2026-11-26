<?php

use App\Http\Controllers\Account;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SellController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\TrackOrderController;
use App\Http\Controllers\Vendor;
use App\Http\Controllers\WishlistController;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\SlugRedirect;
use App\Models\Vendor as VendorModel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/** Send visitors of a renamed address to its new one. */
$renamed = fn (string $model, string $parameter, string $route): Closure => function (Request $request) use ($model, $parameter, $route): RedirectResponse {
    $target = SlugRedirect::target($model, (string) $request->route($parameter));
    abort_if($target === null, 404);

    return redirect()->route($route, $target, 301);
};

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/site.webmanifest', [SeoController::class, 'manifest'])->name('manifest');

Route::get('/', HomeController::class)->name('home');
Route::get('/shop', [ShopController::class, 'index'])->name('shop');
Route::get('/new-in', [ShopController::class, 'newIn'])->name('new-in');
Route::get('/sale', [ShopController::class, 'sale'])->name('sale');
Route::get('/search', [ShopController::class, 'search'])->name('search');
Route::get('/search/suggest', [ShopController::class, 'suggest'])->middleware('throttle:60,1')->name('search.suggest');
Route::get('/category/{category}', [ShopController::class, 'category'])->name('category.show')->missing($renamed(Category::class, 'category', 'category.show'));
Route::get('/product/{product}', [ProductController::class, 'show'])->name('product.show')->missing($renamed(Product::class, 'product', 'product.show'));
Route::get('/page/{page}', [PageController::class, 'show'])->name('page.show')->missing($renamed(Page::class, 'page', 'page.show'));
Route::get('/stores', [StoreController::class, 'index'])->name('stores');
Route::get('/store/{vendor}', [StoreController::class, 'show'])->name('store.show')->missing($renamed(VendorModel::class, 'vendor', 'store.show'));
Route::get('/sell', [SellController::class, 'create'])->name('sell');
Route::post('/sell', [SellController::class, 'store'])->middleware(['auth', 'throttle:forms'])->name('sell.store');
Route::get('/contact', [ContactController::class, 'create'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:forms')->name('contact.store');
Route::post('/newsletter', [NewsletterController::class, 'store'])->middleware('throttle:forms')->name('newsletter.store');

Route::controller(CartController::class)->prefix('cart')->group(function () {
    Route::get('/', 'index')->name('cart');
    Route::post('/items', 'store')->name('cart.store');
    Route::patch('/items/{item}', 'update')->name('cart.update');
    Route::delete('/items/{item}', 'destroy')->name('cart.destroy');
    Route::post('/coupon', 'applyCoupon')->middleware('throttle:forms')->name('cart.coupon.store');
    Route::delete('/coupon', 'removeCoupon')->name('cart.coupon.destroy');
});

Route::controller(ChatController::class)->prefix('chat')->name('chat.')->group(function () {
    Route::middleware('throttle:chat')->group(function () {
        Route::post('visit', 'visit')->name('visit');
        Route::get('state', 'state')->name('state');
        Route::post('typing', 'typing')->name('typing');
        Route::get('attachments/{message}', 'attachment')->whereNumber('message')->name('attachment');
    });

    Route::middleware('throttle:chat-send')->group(function () {
        Route::post('messages', 'store')->name('messages');
        Route::post('close', 'close')->name('close');
        Route::post('rate', 'rate')->name('rate');
    });
});

Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:forms')->name('checkout.store');
Route::get('/checkout/thank-you/{order}', [CheckoutController::class, 'thankYou'])->name('checkout.thank-you');
Route::get('/track-order', [TrackOrderController::class, 'create'])->name('track');
Route::post('/track-order', [TrackOrderController::class, 'show'])->middleware('throttle:forms')->name('track.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [Auth\LoginController::class, 'create'])->name('login');
    Route::post('/login', [Auth\LoginController::class, 'store']);
    Route::get('/register', [Auth\RegisterController::class, 'create'])->name('register');
    Route::post('/register', [Auth\RegisterController::class, 'store'])->middleware('throttle:forms');
    Route::get('/forgot-password', [Auth\ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [Auth\ForgotPasswordController::class, 'store'])->middleware('throttle:forms')->name('password.email');
    Route::get('/reset-password/{token}', [Auth\ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [Auth\ResetPasswordController::class, 'store'])->middleware('throttle:forms')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [Auth\LoginController::class, 'destroy'])->name('logout');
    Route::post('/wishlist/{product}', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
    Route::post('/product/{product}/reviews', [ReviewController::class, 'store'])->middleware('throttle:forms')->name('reviews.store');

    Route::prefix('account')->name('account.')->group(function () {
        Route::get('/', Account\DashboardController::class)->name('dashboard');
        Route::get('/orders', [Account\OrderController::class, 'index'])->name('orders');
        Route::get('/orders/{order}', [Account\OrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/cancel', [Account\OrderController::class, 'cancel'])->name('orders.cancel');
        Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist');
        Route::resource('addresses', Account\AddressController::class)->except('show');
        Route::get('/profile', [Account\ProfileController::class, 'edit'])->name('profile');
        Route::patch('/profile', [Account\ProfileController::class, 'update'])->name('profile.update');
        Route::put('/password', [Account\ProfileController::class, 'updatePassword'])->name('password.update');
    });
});

Route::middleware(['auth', 'vendor'])->prefix('seller')->name('vendor.')->group(function () {
    Route::delete('products/images/{image}', [Vendor\ProductController::class, 'destroyImage'])->name('products.images.destroy');
    Route::resource('products', Vendor\ProductController::class)->except('show');

    Route::get('inventory', [Vendor\InventoryController::class, 'index'])->name('inventory.index');
    Route::get('inventory/history', [Vendor\InventoryController::class, 'history'])->name('inventory.history');
    Route::get('inventory/export', [Vendor\InventoryController::class, 'export'])->name('inventory.export');
    Route::post('inventory/{variant}', [Vendor\InventoryController::class, 'adjust'])->whereNumber('variant')->name('inventory.adjust');

    Route::controller(Vendor\PanelController::class)->group(function () {
        Route::get('/', 'dashboard')->name('dashboard');
        Route::get('orders', 'orders')->name('orders.index');
        Route::get('orders/{vendorOrder}', 'order')->name('orders.show');
        Route::patch('orders/{vendorOrder}', 'updateOrder')->name('orders.update');
        Route::get('earnings', 'earnings')->name('earnings');
        Route::post('payouts', 'requestPayout')->middleware('throttle:forms')->name('payouts.store');
        Route::get('reviews', 'reviews')->name('reviews');
        Route::get('store', 'editStore')->name('store.edit');
        Route::put('store', 'updateStore')->name('store.update');
    });
});

Route::middleware(['auth', 'staff'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    Route::get('profile', [Admin\ProfileController::class, 'edit'])->name('profile.edit');

    Route::middleware('can:products')->group(function () {
        Route::delete('products/images/{image}', [Admin\ProductController::class, 'destroyImage'])->name('products.images.destroy');
        Route::resource('products', Admin\ProductController::class)->except('show');
        Route::resource('attributes', Admin\AttributeController::class)->except(['show', 'create']);
        Route::post('attributes/{attribute}/values', [Admin\AttributeController::class, 'storeValue'])->name('attributes.values.store');
        Route::put('attributes/values/{value}', [Admin\AttributeController::class, 'updateValue'])->name('attributes.values.update');
        Route::delete('attributes/values/{value}', [Admin\AttributeController::class, 'destroyValue'])->name('attributes.values.destroy');
    });

    Route::resource('categories', Admin\CategoryController::class)->except('show')->middleware('can:categories');
    Route::resource('coupons', Admin\CouponController::class)->except('show')->middleware('can:coupons');
    Route::resource('banners', Admin\BannerController::class)->except('show')->middleware('can:banners');
    Route::resource('pages', Admin\PageController::class)->except('show')->middleware('can:pages');

    Route::middleware('can:inventory')->group(function () {
        Route::get('inventory', [Admin\InventoryController::class, 'index'])->name('inventory.index');
        Route::get('inventory/history', [Admin\InventoryController::class, 'history'])->name('inventory.history');
        Route::get('inventory/export', [Admin\InventoryController::class, 'export'])->name('inventory.export');
        Route::get('inventory/find', [Admin\InventoryController::class, 'find'])->name('inventory.find');
        Route::post('inventory/{variant}', [Admin\InventoryController::class, 'adjust'])->whereNumber('variant')->name('inventory.adjust');
        Route::resource('suppliers', Admin\SupplierController::class)->except(['show', 'create']);
        Route::post('purchases/{purchase}/receive', [Admin\PurchaseController::class, 'receive'])->name('purchases.receive');
        Route::post('purchases/{purchase}/cancel', [Admin\PurchaseController::class, 'cancel'])->name('purchases.cancel');
        Route::resource('purchases', Admin\PurchaseController::class)->except('destroy');
    });

    Route::middleware('can:vendors')->controller(Admin\VendorController::class)->prefix('sellers')->name('vendors.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('products', 'products')->name('products');
        Route::patch('products/{product}', 'review')->name('products.review');
        Route::get('payouts', 'payouts')->name('payouts');
        Route::patch('payouts/{payout}', 'closePayout')->whereNumber('payout')->name('payouts.close');
        Route::get('view/{vendor}', 'show')->name('show');
        Route::patch('view/{vendor}', 'update')->name('update');
        Route::post('view/{vendor}/adjust', 'adjust')->name('adjust');
    });

    Route::middleware('can:orders')->group(function () {
        Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
        Route::patch('orders/{order}', [Admin\OrderController::class, 'update'])->name('orders.update');
        Route::get('orders/{order}/invoice', [Admin\OrderController::class, 'invoice'])->name('orders.invoice');
    });

    Route::middleware('can:users')->group(function () {
        Route::resource('users', Admin\UserController::class)->except('show');
        Route::patch('users/{user}/role', [Admin\UserController::class, 'updateRole'])->name('users.role');
        Route::patch('users/{user}/status', [Admin\UserController::class, 'updateStatus'])->name('users.status');
        Route::put('users/{user}/password', [Admin\UserController::class, 'updatePassword'])->name('users.password');
        Route::post('users/{user}/reset-link', [Admin\UserController::class, 'sendResetLink'])->middleware('throttle:forms')->name('users.reset-link');

        Route::get('customers', [Admin\CustomerController::class, 'index'])->name('customers.index');
        Route::get('customers/{user}', [Admin\CustomerController::class, 'show'])->name('customers.show');
        Route::patch('customers/{user}', [Admin\CustomerController::class, 'update'])->name('customers.update');
    });

    Route::middleware('can:roles')->group(function () {
        Route::get('roles', [Admin\RoleController::class, 'edit'])->name('roles.edit');
        Route::put('roles', [Admin\RoleController::class, 'update'])->name('roles.update');
    });

    Route::middleware('can:menus')->group(function () {
        Route::post('menus/many', [Admin\MenuController::class, 'storeMany'])->name('menus.store-many');
        Route::patch('menus/{menu}/place', [Admin\MenuController::class, 'place'])->name('menus.place');
        Route::patch('menus/{menu}/toggle', [Admin\MenuController::class, 'toggle'])->name('menus.toggle');
        Route::resource('menus', Admin\MenuController::class)->except('show');
    });

    Route::middleware('can:reviews')->group(function () {
        Route::get('reviews', [Admin\ReviewController::class, 'index'])->name('reviews.index');
        Route::patch('reviews/{review}', [Admin\ReviewController::class, 'update'])->name('reviews.update');
        Route::delete('reviews/{review}', [Admin\ReviewController::class, 'destroy'])->name('reviews.destroy');
    });

    Route::middleware('can:messages')->group(function () {
        Route::get('messages', [Admin\MessageController::class, 'index'])->name('messages.index');
        Route::get('messages/{message}', [Admin\MessageController::class, 'show'])->name('messages.show');
        Route::post('messages/{message}/reply', [Admin\MessageController::class, 'reply'])->middleware('throttle:forms')->name('messages.reply');
        Route::delete('messages/{message}', [Admin\MessageController::class, 'destroy'])->name('messages.destroy');
    });

    Route::middleware('can:chat')->prefix('chat')->name('chat.')->group(function () {
        Route::resource('replies', Admin\CannedReplyController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::controller(Admin\ChatController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('poll', 'poll')->name('poll');
            Route::get('summary', 'summary')->name('summary');
            Route::get('team', 'team')->name('team');
            Route::get('visitors', 'visitors')->name('visitors');
            Route::post('visitors/{visitor}', 'startWith')->whereNumber('visitor')->name('visitors.start');
            Route::post('availability', 'availability')->name('availability');
            Route::get('attachments/{message}', 'attachment')->whereNumber('message')->name('attachment');
            Route::get('{conversation}', 'index')->whereNumber('conversation')->name('show');
            Route::patch('{conversation}', 'update')->whereNumber('conversation')->name('update');
            Route::delete('{conversation}', 'destroy')->whereNumber('conversation')->name('destroy');
            Route::post('{conversation}/messages', 'store')->whereNumber('conversation')->name('store');
            Route::post('{conversation}/typing', 'typing')->whereNumber('conversation')->name('typing');
            Route::patch('{conversation}/block', 'block')->whereNumber('conversation')->name('block');
        });
    });

    Route::middleware('can:subscribers')->group(function () {
        Route::get('subscribers', [Admin\SubscriberController::class, 'index'])->name('subscribers.index');
        Route::delete('subscribers/{subscriber}', [Admin\SubscriberController::class, 'destroy'])->name('subscribers.destroy');
    });

    Route::middleware('can:settings')->group(function () {
        Route::get('settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');
    });
});
