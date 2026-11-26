@extends('layouts.admin')
@section('title', $coupon->exists ? 'Edit '.$coupon->code : 'Add coupon')
@section('back', route('admin.coupons.index'))

@section('content')
    <form method="POST" action="{{ $coupon->exists ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}" class="card grid max-w-4xl gap-5 p-5 sm:grid-cols-2 sm:p-6" x-data="{ type: @js(old('type', $coupon->type)) }">
        @csrf
        @if ($coupon->exists) @method('PUT') @endif
        <x-field name="code" label="Code" required :value="$coupon->code" maxlength="40" style="text-transform:uppercase" />
        <div><label for="type" class="field-label">Discount type</label><select id="type" name="type" x-model="type" class="field"><option value="percent">Percentage</option><option value="fixed">Fixed amount</option></select></div>
        <div><label for="value" class="field-label" x-text="type === 'percent' ? 'Percent off' : 'Amount off (৳)'">Value</label><input id="value" type="number" min="1" name="value" required value="{{ old('value', $coupon->value) }}" class="field"></div>
        <x-field name="max_discount" label="Largest discount (৳)" type="number" min="1" :value="$coupon->max_discount" />
        <x-field name="min_order" label="Minimum order (৳)" type="number" min="0" :value="$coupon->min_order ?? 0" />
        <x-field name="usage_limit" label="Total uses allowed" type="number" min="1" :value="$coupon->usage_limit" />
        <x-field name="starts_at" label="Starts" type="date" :value="$coupon->starts_at?->format('Y-m-d')" />
        <x-field name="ends_at" label="Ends" type="date" :value="$coupon->ends_at?->format('Y-m-d')" hint="Works through the end of this day." />
        <div class="sm:col-span-2"><x-admin.toggle name="is_active" label="Active" :checked="$coupon->is_active" /></div>
        <div class="sm:col-span-2"><button class="btn btn-primary">Save coupon</button></div>
    </form>
@endsection
