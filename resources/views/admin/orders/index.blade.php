@extends('layouts.admin')
@section('title', 'Orders')

@section('content')
    <div class="no-scrollbar mb-4 flex gap-2 overflow-x-auto">
        <a href="{{ route('admin.orders.index') }}" @class(['btn min-h-10 py-2', $status === null ? 'btn-primary' : 'btn-outline'])>All ({{ $counts->sum() }})</a>
        @foreach (App\Enums\OrderStatus::cases() as $case)
            <a href="{{ route('admin.orders.index', ['status' => $case->value]) }}" @class(['btn min-h-10 py-2', $status === $case ? 'btn-primary' : 'btn-outline'])>{{ $case->label() }} ({{ $counts[$case->value] ?? 0 }})</a>
        @endforeach
    </div>
    <div class="card overflow-hidden">
        <form class="flex flex-wrap gap-3 p-4 sm:px-6" role="search">
            @if ($status)<input type="hidden" name="status" value="{{ $status->value }}">@endif
            <label for="q" class="sr-only">Search orders</label>
            <input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Order number, name or phone" class="field max-w-sm">
            <button class="btn btn-outline">Search</button>
            @if (request('q'))<a href="{{ route('admin.orders.index', array_filter(['status' => $status?->value])) }}" class="btn text-gray-500">Clear</a>@endif
        </form>
        @if ($orders->isEmpty())<x-admin.empty icon="cart">No orders match.</x-admin.empty>@else<div class="overflow-x-auto">@include('admin.orders.table')</div>@endif
    </div>
    <div class="mt-6">{{ $orders->links('partials.pagination') }}</div>
@endsection
