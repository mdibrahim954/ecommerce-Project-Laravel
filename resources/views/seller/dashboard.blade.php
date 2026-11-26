@extends('layouts.admin')
@section('title', $vendor->name)
@section('actions')<a href="{{ route('store.show', $vendor) }}" target="_blank" class="btn btn-outline"><x-icon name="external" />View store</a><a href="{{ route('vendor.products.create') }}" class="btn btn-primary"><x-icon name="plus" />Add product</a>@endsection

@section('content')
    @if (blank($vendor->payout_account))<div class="mb-5 rounded-xl border border-amber-400/50 bg-amber-50 px-4 py-3 text-amber-900 dark:bg-amber-500/15 dark:text-amber-200">Add your payout account in <a href="{{ route('vendor.store.edit') }}" class="underline">store settings</a> to receive money.</div>@endif
    <dl class="mb-6 grid grid-cols-2 gap-4 xl:grid-cols-4">@foreach ([['Can be withdrawn', money($available), route('vendor.earnings')], ['From open orders', money($upcoming), route('vendor.earnings')], ['Orders to ship', $toShip, route('vendor.orders.index')], ['Products', $productCount.($pendingProducts ? " ({$pendingProducts} in review)" : ''), route('vendor.products.index')]] as [$label, $value, $url])<a href="{{ $url }}" class="card block p-5 hover:border-brand-300"><dt class="text-gray-500 dark:text-gray-400">{{ $label }}</dt><dd class="mt-1 text-xl font-bold text-gray-800 sm:text-2xl dark:text-white/90">{{ $value }}</dd></a>@endforeach</dl>
    <section class="card mb-6 overflow-hidden px-5 pt-5 sm:px-6 sm:pt-6" aria-labelledby="statistics-title" x-data="{ metric: 'revenue' }">
        <div class="flex flex-wrap items-center justify-between gap-3"><h2 id="statistics-title" class="card-title">Last 30 days</h2><div class="flex rounded-lg bg-gray-100 p-0.5 dark:bg-gray-900">@foreach (['revenue' => 'Sales', 'orders' => 'Orders'] as $key => $label)<button type="button" data-metric-switch="{{ $key }}" @click="metric = '{{ $key }}'" :aria-pressed="metric === '{{ $key }}'" class="min-h-9 rounded-md px-4 text-sm font-medium" :class="metric === '{{ $key }}' ? 'bg-white text-gray-900 shadow-theme-xs dark:bg-gray-800 dark:text-white' : 'text-gray-500'">{{ $label }}</button>@endforeach</div></div>
        <div class="mt-2 -ml-3" data-chart="statistics" data-metric="revenue" data-series="{{ json_encode(['labels' => $dayLabels, 'revenue' => $dayRevenue, 'orders' => $dayOrders]) }}" role="img" aria-label="Daily sales for the last 30 days"></div>
    </section>
    <section class="card overflow-hidden" aria-label="Latest orders"><h2 class="card-title p-5 sm:px-6">Latest orders</h2>@include('seller.order-table')</section>
@endsection
