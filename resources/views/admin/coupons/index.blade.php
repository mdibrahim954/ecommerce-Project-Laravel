@extends('layouts.admin')
@section('title', 'Coupons')
@section('actions')<a href="{{ route('admin.coupons.create') }}" class="btn btn-primary"><x-icon name="plus" />Add coupon</a>@endsection

@section('content')
    <div class="card overflow-hidden">
        @if ($coupons->isEmpty())
            <x-admin.empty icon="tag">Create a coupon to give customers a discount at checkout.</x-admin.empty>
        @else
            <div class="overflow-x-auto"><table class="table">
                <thead><tr><th>Code</th><th>Discount</th><th>Minimum order</th><th>Used</th><th>Ends</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>@foreach ($coupons as $coupon)<tr><td class="font-semibold text-gray-800 dark:text-white/90">{{ $coupon->code }}</td><td>{{ $coupon->type === 'percent' ? $coupon->value.'%' : money($coupon->value) }}@if ($coupon->max_discount)<span class="block text-xs text-gray-500">up to {{ money($coupon->max_discount) }}</span>@endif</td><td>{{ money($coupon->min_order) }}</td><td>{{ $coupon->used_count }}{{ $coupon->usage_limit ? ' of '.$coupon->usage_limit : '' }}</td><td>{{ $coupon->ends_at?->format('j M Y') ?? 'No end date' }}</td><td>@if ($coupon->ends_at?->isPast())<x-badge tone="red">Expired</x-badge>@else<x-badge :tone="$coupon->is_active ? 'green' : 'gray'">{{ $coupon->is_active ? 'Active' : 'Off' }}</x-badge>@endif</td><td class="text-right whitespace-nowrap"><a href="{{ route('admin.coupons.edit', $coupon) }}" class="icon-btn" aria-label="Edit {{ $coupon->code }}"><x-icon name="edit" class="size-[18px]" /></a><x-admin.delete :action="route('admin.coupons.destroy', $coupon)" :title="'Delete '.$coupon->code.'?'" /></td></tr>@endforeach</tbody>
            </table></div>
        @endif
    </div>
    <div class="mt-6">{{ $coupons->links('partials.pagination') }}</div>
@endsection
