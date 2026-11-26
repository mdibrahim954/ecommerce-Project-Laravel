@extends('layouts.admin')
@section('title', 'Dashboard')

@section('content')
    <div class="grid grid-cols-12 gap-4 md:gap-6">
        <div class="col-span-12 min-w-0 space-y-4 md:space-y-6 xl:col-span-7">
            <div class="grid gap-4 sm:grid-cols-2 md:gap-6">
                @foreach ([['Customers', number_format($customerCount), $customerGrowth, 'users', route('admin.customers.index')], ['Orders', number_format($orderCount), $orderGrowth, 'package', route('admin.orders.index')]] as [$label, $value, $growth, $icon, $url])
                    <a href="{{ $url }}" class="card block p-5 hover:border-brand-300 md:p-6">
                        <span class="grid size-12 place-items-center rounded-xl bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-white/90"><x-icon :name="$icon" class="size-6" /></span>
                        <span class="mt-5 flex items-end justify-between"><span><span class="block text-sm text-gray-500 dark:text-gray-400">{{ $label }}</span><span class="mt-1 block text-2xl font-bold text-gray-800 dark:text-white/90">{{ $value }}</span></span><x-admin.growth :value="$growth" /></span>
                    </a>
                @endforeach
            </div>
            <section class="card overflow-hidden px-5 pt-5 sm:px-6 sm:pt-6" aria-labelledby="monthly-title">
                <h2 id="monthly-title" class="card-title">Monthly sales, {{ now()->year }}</h2>
                <div class="-ml-3" data-chart="monthly" data-series="{{ json_encode(['labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'], 'values' => $monthlySales]) }}" role="img" aria-label="Bar chart of sales for each month of {{ now()->year }}"></div>
            </section>
        </div>

        <section class="card col-span-12 flex flex-col overflow-hidden bg-gray-100 xl:col-span-5 dark:bg-white/3" aria-labelledby="target-title">
            <div class="flex-1 rounded-2xl bg-white p-5 pb-8 sm:p-6 dark:bg-gray-900">
                <div class="flex items-start justify-between"><div><h2 id="target-title" class="card-title">Monthly target</h2><p class="mt-1 text-gray-500 dark:text-gray-400">{{ now()->format('F') }} sales against your target</p></div>@can('settings')<a href="{{ route('admin.settings.edit') }}" class="text-sm text-brand-600 hover:underline dark:text-brand-300">Change</a>@endcan</div>
                <div class="relative mx-auto max-w-xs pt-4"><div data-chart="target" data-series="{{ json_encode(['value' => $targetPercent]) }}" role="img" aria-label="{{ $targetPercent }} percent of target reached"></div></div>
                <div class="-mt-24 text-center"><x-admin.growth :value="$revenueGrowth" /></div>
                <p class="mx-auto mt-6 max-w-sm text-center text-base text-gray-500 dark:text-gray-400">You have sold {{ money($monthRevenue) }} this month.@if ($monthRevenue < $target) {{ money($target - $monthRevenue) }} to go.@else The target is reached.@endif</p>
            </div>
            <dl class="grid grid-cols-3 divide-x divide-gray-200 py-5 text-center dark:divide-gray-800">
                @foreach ([['Target', $target], ['This month', $monthRevenue], ['Today', $todayRevenue]] as [$label, $value])
                    <div><dt class="text-sm text-gray-500 dark:text-gray-400">{{ $label }}</dt><dd class="mt-1 text-lg font-semibold text-gray-800 dark:text-white/90">{{ money($value) }}</dd></div>
                @endforeach
            </dl>
        </section>

        <section class="card col-span-12 overflow-hidden px-5 pt-5 sm:px-6 sm:pt-6" aria-labelledby="statistics-title" x-data="{ metric: 'revenue' }">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div><h2 id="statistics-title" class="card-title">Last 30 days</h2><p class="mt-1 text-gray-500 dark:text-gray-400">Cancelled and returned orders are left out</p></div>
                <div class="flex rounded-lg bg-gray-100 p-0.5 dark:bg-gray-900">
                    @foreach (['revenue' => 'Revenue', 'orders' => 'Orders'] as $key => $label)
                        <button type="button" data-metric-switch="{{ $key }}" @click="metric = '{{ $key }}'" :aria-pressed="metric === '{{ $key }}'" class="min-h-9 rounded-md px-4 text-sm font-medium" :class="metric === '{{ $key }}' ? 'bg-white text-gray-900 shadow-theme-xs dark:bg-gray-800 dark:text-white' : 'text-gray-500'">{{ $label }}</button>
                    @endforeach
                </div>
            </div>
            <div class="mt-2 -ml-3" data-chart="statistics" data-metric="revenue" data-series="{{ json_encode(['labels' => $dayLabels, 'revenue' => $dayRevenue, 'orders' => $dayOrders]) }}" role="img" aria-label="Daily sales for the last 30 days"></div>
        </section>

        <section class="card col-span-12 xl:col-span-4" aria-labelledby="status-title">
            <h2 id="status-title" class="card-title p-5 sm:p-6">Orders by status</h2>
            <ul class="space-y-4 px-5 pb-6 sm:px-6">
                @foreach (App\Enums\OrderStatus::cases() as $status)
                    @php($share = $orderCount > 0 ? round(($statusCounts[$status->value] ?? 0) / $orderCount * 100) : 0)
                    <li><a href="{{ route('admin.orders.index', ['status' => $status->value]) }}" class="block hover:text-brand-600"><span class="flex justify-between"><span>{{ $status->label() }}</span><span class="font-medium">{{ $statusCounts[$status->value] ?? 0 }}</span></span><span class="mt-1.5 block h-2 rounded-full bg-gray-100 dark:bg-gray-800"><span class="block h-full rounded-full bg-brand-600" style="width: {{ $share }}%"></span></span></a></li>
                @endforeach
            </ul>
        </section>

        <section class="card col-span-12 overflow-hidden xl:col-span-8" aria-labelledby="recent-title">
            <div class="flex items-center justify-between p-5 sm:px-6"><h2 id="recent-title" class="card-title">Recent orders</h2><a href="{{ route('admin.orders.index') }}" class="btn btn-outline min-h-10 py-2">See all</a></div>
            <div class="overflow-x-auto">@include('admin.orders.table', ['orders' => $recentOrders])</div>
        </section>

        <section class="card col-span-12 overflow-hidden lg:col-span-6" aria-labelledby="top-title">
            <h2 id="top-title" class="card-title p-5 sm:px-6">Best sellers</h2>
            <ul class="divide-y divide-gray-100 border-t border-gray-100 dark:divide-gray-800 dark:border-gray-800">
                @forelse ($topProducts as $product)
                    <li><a href="{{ route('admin.products.edit', $product) }}" class="flex items-center gap-4 px-5 py-3 hover:bg-gray-50 sm:px-6 dark:hover:bg-white/3"><img src="{{ $product->imageUrl(120) }}" alt="" class="size-12 rounded-md object-cover object-top"><span class="min-w-0 flex-1"><span class="block truncate font-medium text-gray-800 dark:text-white/90">{{ $product->name }}</span><span class="text-xs text-gray-500">{{ $product->category->name }}</span></span><span class="text-right"><span class="block font-medium">{{ $product->sold_count }} sold</span><span class="text-xs text-gray-500">{{ $product->priceLabel() }}</span></span></a></li>
                @empty
                    <li><x-admin.empty>Sales will show here after the first order.</x-admin.empty></li>
                @endforelse
            </ul>
        </section>

        <section class="card col-span-12 overflow-hidden lg:col-span-6" aria-labelledby="stock-title">
            <h2 id="stock-title" class="card-title p-5 sm:px-6">Low stock</h2>
            <ul class="divide-y divide-gray-100 border-t border-gray-100 dark:divide-gray-800 dark:border-gray-800">
                @forelse ($lowStock as $variant)
                    <li><a href="{{ route('admin.products.edit', $variant->product) }}" class="flex items-center gap-4 px-5 py-3 hover:bg-gray-50 sm:px-6 dark:hover:bg-white/3"><img src="{{ $variant->product->imageUrl(120) }}" alt="" class="size-12 rounded-md object-cover object-top"><span class="min-w-0 flex-1"><span class="block truncate font-medium text-gray-800 dark:text-white/90">{{ $variant->product->name }}</span><span class="text-xs text-gray-500">{{ $variant->optionLabel() ?: $variant->sku }}</span></span><x-badge :tone="$variant->stock === 0 ? 'red' : 'amber'">{{ $variant->stock === 0 ? 'Sold out' : $variant->stock.' left' }}</x-badge></a></li>
                @empty
                    <li><x-admin.empty icon="check">Everything is well stocked.</x-admin.empty></li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection
