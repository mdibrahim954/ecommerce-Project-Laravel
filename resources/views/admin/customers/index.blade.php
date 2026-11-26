@extends('layouts.admin')
@section('title', 'Customers')

@section('content')
    <div class="card overflow-hidden">
        <form class="flex flex-wrap gap-3 p-4 sm:px-6" role="search"><label for="q" class="sr-only">Search customers</label><input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Name, email or phone" class="field max-w-sm"><button class="btn btn-outline">Search</button></form>
        @if ($customers->isEmpty())
            <x-admin.empty icon="users">No customers match.</x-admin.empty>
        @else
            <div class="overflow-x-auto"><table class="table">
                <thead><tr><th>Customer</th><th>Phone</th><th>Orders</th><th>Spent</th><th>Joined</th><th>Status</th></tr></thead>
                <tbody>@foreach ($customers as $customer)<tr class="hover:bg-gray-50 dark:hover:bg-white/3"><td><a href="{{ route('admin.customers.show', $customer) }}" class="flex items-center gap-3"><span class="grid size-10 place-items-center rounded-full bg-brand-100 text-xs font-semibold text-brand-700">{{ $customer->initials() }}</span><span><span class="block font-medium text-gray-800 hover:text-brand-600 dark:text-white/90">{{ $customer->name }}</span><span class="text-xs text-gray-500">{{ $customer->email }}</span></span></a></td><td>{{ $customer->phone }}</td><td>{{ $customer->orders_count }}</td><td class="font-medium">{{ money((int) $customer->spent) }}</td><td class="whitespace-nowrap">{{ $customer->created_at->format('j M Y') }}</td><td><x-badge :tone="$customer->is_active ? 'green' : 'red'">{{ $customer->is_active ? 'Active' : 'Deactivated' }}</x-badge></td></tr>@endforeach</tbody>
            </table></div>
        @endif
    </div>
    <div class="mt-6">{{ $customers->links('partials.pagination') }}</div>
@endsection
