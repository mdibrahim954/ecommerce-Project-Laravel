@extends('layouts.account')
@section('title', 'Orders')

@section('account')
    @include('account.order-list')
    <div class="mt-8">{{ $orders->links('partials.pagination') }}</div>
@endsection
