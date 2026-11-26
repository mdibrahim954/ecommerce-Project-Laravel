<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\Permission;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\AdminNavigation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        if (! $request->user()->hasPermission(Permission::Dashboard)) {
            return redirect()->route(AdminNavigation::homeRoute($request->user()));
        }

        $monthStart = now()->startOfMonth();
        $lastMonthStart = $monthStart->copy()->subMonthNoOverflow();
        $customers = User::query()->where('role', UserRole::Customer);
        $yearSales = $this->soldOrders()->where('created_at', '>=', now()->startOfYear())->get(['id', 'total', 'created_at']);
        $recentSales = $this->soldOrders()->where('created_at', '>=', today()->subDays(29))->get(['id', 'total', 'created_at']);
        $monthRevenue = (int) $yearSales->where('created_at', '>=', $monthStart)->sum('total');
        $lastMonthRevenue = (int) $this->soldOrders()->whereBetween('created_at', [$lastMonthStart, $monthStart])->sum('total');
        $target = (int) setting('monthly_target');
        $days = collect(range(29, 0))->map(fn (int $ago): Carbon => today()->subDays($ago));
        $dailySales = $recentSales->groupBy(fn (Order $order): string => $order->created_at->toDateString());

        return view('admin.dashboard', [
            'customerCount' => (clone $customers)->count(),
            'customerGrowth' => $this->growth(
                (clone $customers)->where('created_at', '>=', $monthStart)->count(),
                (clone $customers)->whereBetween('created_at', [$lastMonthStart, $monthStart])->count(),
            ),
            'orderCount' => Order::query()->count(),
            'orderGrowth' => $this->growth(
                Order::query()->where('created_at', '>=', $monthStart)->count(),
                Order::query()->whereBetween('created_at', [$lastMonthStart, $monthStart])->count(),
            ),
            'monthRevenue' => $monthRevenue,
            'revenueGrowth' => $this->growth($monthRevenue, $lastMonthRevenue),
            'todayRevenue' => (int) $recentSales->where('created_at', '>=', today())->sum('total'),
            'target' => $target,
            'targetPercent' => $target > 0 ? min(100, round($monthRevenue / $target * 100, 1)) : 0,
            'monthlySales' => collect(range(1, 12))->map(fn (int $month): int => (int) $yearSales->filter(fn (Order $order): bool => $order->created_at->month === $month)->sum('total')),
            'dayLabels' => $days->map(fn (Carbon $day): string => $day->format('j M')),
            'dayRevenue' => $days->map(fn (Carbon $day): int => (int) $dailySales->get($day->toDateString(), new Collection)->sum('total')),
            'dayOrders' => $days->map(fn (Carbon $day): int => $dailySales->get($day->toDateString(), new Collection)->count()),
            'statusCounts' => Order::query()->toBase()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
            'recentOrders' => Order::query()->withCount('items')->latest()->latest('id')->limit(6)->get(),
            'topProducts' => Product::query()->with(['images', 'category'])->where('sold_count', '>', 0)->orderByDesc('sold_count')->limit(5)->get(),
            'lowStock' => ProductVariant::query()
                ->whereHas('product', fn (Builder $product) => $product->where('is_active', true))
                ->with(['product.images', 'values.attribute'])
                ->where('is_active', true)
                ->where('manage_stock', true)
                ->where('stock', '<=', (int) setting('low_stock_level'))
                ->orderBy('stock')
                ->limit(5)
                ->get(),
        ]);
    }

    /** @return Builder<Order> */
    private function soldOrders(): Builder
    {
        return Order::query()->whereNotIn('status', [OrderStatus::Cancelled, OrderStatus::Returned]);
    }

    /** Percentage change against the previous period, or null when there is nothing to compare with. */
    private function growth(int $current, int $previous): ?float
    {
        return $previous > 0 ? round(($current - $previous) / $previous * 100, 1) : null;
    }
}
