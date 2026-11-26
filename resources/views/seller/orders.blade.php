@extends('layouts.admin')
@section('title', 'Orders')

@section('content')
    <nav class="no-scrollbar mb-4 flex gap-2 overflow-x-auto" aria-label="Status"><a href="{{ route('vendor.orders.index') }}" @class(['btn min-h-10 py-2', $status === null ? 'btn-primary' : 'btn-outline'])>All ({{ $counts->sum() }})</a>@foreach (App\Enums\OrderStatus::cases() as $case)<a href="{{ route('vendor.orders.index', ['status' => $case->value]) }}" @class(['btn min-h-10 py-2', $status === $case ? 'btn-primary' : 'btn-outline'])>{{ $case->label() }} ({{ $counts[$case->value] ?? 0 }})</a>@endforeach</nav>
    <div class="card overflow-hidden">@include('seller.order-table')</div>
    <div class="mt-6">{{ $orders->links('partials.pagination') }}</div>
@endsection
