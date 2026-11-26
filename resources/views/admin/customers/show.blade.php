@extends('layouts.admin')
@section('title', $customer->name)
@section('back', route('admin.customers.index'))

@section('content')
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[340px_minmax(0,1fr)]">
        <div class="space-y-6">
            <section class="card p-5 sm:p-6" aria-label="Profile">
                <span class="grid size-16 place-items-center rounded-full bg-brand-100 text-lg font-semibold text-brand-700">{{ $customer->initials() }}</span>
                <p class="mt-4">{{ $customer->email }}<br>{{ $customer->phone }}</p>
                <dl class="mt-4 grid grid-cols-2 gap-4"><div><dt class="text-xs text-gray-500">Orders</dt><dd class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ $orders->total() }}</dd></div><div><dt class="text-xs text-gray-500">Spent</dt><dd class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ money($spent) }}</dd></div><div><dt class="text-xs text-gray-500">Joined</dt><dd>{{ $customer->created_at->format('j M Y') }}</dd></div><div><dt class="text-xs text-gray-500">Last sign-in</dt><dd>{{ $customer->last_login_at?->diffForHumans() ?? 'Never' }}</dd></div></dl>
                <form method="POST" action="{{ route('admin.customers.update', $customer) }}" class="mt-5">@csrf @method('PATCH')<input type="hidden" name="is_active" value="{{ $customer->is_active ? 0 : 1 }}"><button class="btn btn-outline w-full">{{ $customer->is_active ? 'Deactivate account' : 'Activate account' }}</button></form>
                <p class="mt-2 text-xs text-gray-500">A deactivated customer cannot sign in.</p>
            </section>
            @if ($customer->addresses->isNotEmpty())<section class="card p-5 sm:p-6" aria-label="Addresses"><h2 class="card-title">Addresses</h2>@foreach ($customer->addresses as $address)<p class="mt-3">{{ $address->label }}<br>{{ $address->address }}, {{ $address->area }}, {{ $address->district }}</p>@endforeach</section>@endif
        </div>
        <section class="card self-start overflow-hidden" aria-label="Orders">
            <h2 class="card-title p-5 sm:px-6">Orders</h2>
            @if ($orders->isEmpty())<x-admin.empty icon="cart">No orders yet.</x-admin.empty>@else<div class="overflow-x-auto">@include('admin.orders.table')</div><div class="p-5">{{ $orders->links('partials.pagination') }}</div>@endif
        </section>
    </div>
@endsection
