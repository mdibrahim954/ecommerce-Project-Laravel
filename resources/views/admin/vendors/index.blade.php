@extends('layouts.admin')
@section('title', 'Sellers')
@section('actions')<a href="{{ route('admin.vendors.create') }}" class="btn btn-primary"><x-icon name="plus" />Add seller</a>@endsection

@section('content')
    <nav class="no-scrollbar mb-4 flex gap-2 overflow-x-auto" aria-label="Status"><a href="{{ route('admin.vendors.index') }}" @class(['btn min-h-10 py-2', $status === null ? 'btn-primary' : 'btn-outline'])>All ({{ $counts->sum() }})</a>@foreach (App\Enums\VendorStatus::cases() as $case)<a href="{{ route('admin.vendors.index', ['status' => $case->value]) }}" @class(['btn min-h-10 py-2', $status === $case ? 'btn-primary' : 'btn-outline'])>{{ $case->label() }} ({{ $counts[$case->value] ?? 0 }})</a>@endforeach</nav>
    <div class="card overflow-hidden">
        <form class="flex flex-wrap gap-3 p-4 sm:px-6" role="search">@if ($status)<input type="hidden" name="status" value="{{ $status->value }}">@endif<label for="q" class="sr-only">Search sellers</label><input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Store, email or phone" class="field sm:max-w-sm"><button class="btn btn-outline">Search</button></form>
        @if ($vendors->isEmpty())
            <x-admin.empty icon="home">No sellers here yet. Share <a href="{{ route('sell') }}" class="text-brand-600 underline dark:text-brand-300">{{ route('sell') }}</a> so people can apply.</x-admin.empty>
        @else
            <div class="overflow-x-auto"><table class="table"><thead><tr><th>Store</th><th>Owner</th><th>Products</th><th>Sales</th><th>Commission</th><th>Balance</th><th>Status</th></tr></thead><tbody>@foreach ($vendors as $vendor)<tr class="hover:bg-gray-50 dark:hover:bg-white/3"><td><a href="{{ route('admin.vendors.show', $vendor) }}" class="flex items-center gap-3">@if ($vendor->logoUrl())<img src="{{ $vendor->logoUrl() }}" alt="" class="size-10 rounded-full object-cover">@else<span class="grid size-10 shrink-0 place-items-center rounded-full bg-brand-100 text-xs font-semibold text-brand-700">{{ $vendor->initials() }}</span>@endif<span class="font-medium text-gray-800 hover:text-brand-600 dark:text-white/90">{{ $vendor->name }}</span></a></td><td>{{ $vendor->user?->name ?? 'Removed' }}<span class="block text-xs text-gray-500">{{ $vendor->phone }}</span></td><td>{{ $vendor->products_count }}</td><td>{{ money((int) $vendor->sales) }}</td><td>{{ $vendor->commissionRate() + 0 }}%</td><td class="font-medium">{{ money((int) $vendor->balance) }}</td><td><x-badge :tone="$vendor->status->tone()">{{ $vendor->status->label() }}</x-badge></td></tr>@endforeach</tbody></table></div>
        @endif
    </div>
    <div class="mt-6">{{ $vendors->links('partials.pagination') }}</div>
@endsection
