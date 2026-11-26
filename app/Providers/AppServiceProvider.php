<?php

namespace App\Providers;

use App\Enums\OrderStatus;
use App\Enums\Permission;
use App\Models\ChatConversation;
use App\Models\ContactMessage;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Page;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorOrder;
use App\Models\VendorPayout;
use App\Services\CartService;
use App\Support\AdminNavigation;
use App\Support\VendorNavigation;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(CartService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::shouldBeStrict($this->app->runningUnitTests());
        Password::defaults(fn (): Password => Password::min(8)->letters()->numbers());

        foreach (Permission::cases() as $permission) {
            Gate::define($permission->value, fn (User $user): bool => $user->hasPermission($permission));
        }

        Gate::define('roles', fn (User $user): bool => $user->isSuperAdmin());

        RateLimiter::for('forms', fn (Request $request): Limit => Limit::perMinute(8)->by($request->ip()));

        RateLimiter::for('chat', fn (Request $request): array => [
            Limit::perMinute(90)->by('session|'.$request->session()->getId()),
            Limit::perMinute(600)->by('ip|'.$request->ip()),
        ]);

        RateLimiter::for('chat-send', fn (Request $request): array => [
            Limit::perMinute(20)->by('session|'.$request->session()->getId()),
            Limit::perMinute(60)->by('ip|'.$request->ip()),
        ]);

        View::composer('layouts.admin', function (\Illuminate\View\View $view): void {
            $view->with([
                'isVendorPanel' => request()->routeIs('vendor.*'),
                'navigation' => request()->routeIs('vendor.*') ? VendorNavigation::items() : AdminNavigation::for(Auth::user()),
                'homeRoute' => request()->routeIs('vendor.*') ? 'vendor.dashboard' : 'admin.dashboard',
                'badges' => request()->routeIs('vendor.*') ? [
                    'vendorOrders' => VendorOrder::query()->where('vendor_id', Auth::user()->vendor->id)->whereIn('status', [OrderStatus::Pending, OrderStatus::Confirmed, OrderStatus::Processing])->count(),
                    'unreadChats' => 0,
                    'unreadMessages' => 0,
                ] : [
                    'waitingVendors' => Vendor::query()->where('status', 'pending')->count() + Product::query()->whereNotNull('vendor_id')->where('approval', 'pending')->count() + VendorPayout::query()->where('status', 'pending')->count(),
                    'pendingOrders' => Order::query()->where('status', OrderStatus::Pending)->count(),
                    'pendingReviews' => Review::query()->where('is_approved', false)->count(),
                    'unreadChats' => ChatConversation::query()->where('status', 'open')->whereHas('unreadFromVisitor')->count(),
                    'unreadMessages' => ContactMessage::query()->whereNull('read_at')->count(),
                ],
            ]);
        });

        View::composer('layouts.shop', function (\Illuminate\View\View $view): void {
            $view->with([
                'menu' => MenuItem::tree(onlyVisible: true),
                'footerPages' => Page::query()
                    ->where('is_active', true)
                    ->whereNotNull('footer_group')
                    ->orderBy('sort_order')
                    ->get()
                    ->groupBy('footer_group'),
                'cartSummary' => app(CartService::class)->summary(),
                'wishlistIds' => Auth::user()?->wishlist()->pluck('products.id')->all() ?? [],
            ]);
        });
    }
}
