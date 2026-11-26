@extends('layouts.account')
@section('title', $address->exists ? 'Edit address' : 'Add address')

@section('account')
    <form method="POST" action="{{ $address->exists ? route('account.addresses.update', $address) : route('account.addresses.store') }}" class="grid max-w-2xl gap-4 sm:grid-cols-2">
        @csrf
        @if ($address->exists) @method('PUT') @endif
        <x-field name="label" label="Name this address" required :value="$address->label ?? 'Home'" class="sm:col-span-2" />
        <x-field name="name" label="Full name" required :value="$address->name ?? auth()->user()->name" autocomplete="name" />
        <x-field name="phone" label="Mobile number" type="tel" required :value="$address->phone ?? auth()->user()->phone" autocomplete="tel" />
        <div>
            <label for="district" class="field-label">District</label>
            <select id="district" name="district" required class="field">@foreach (App\Support\Districts::ALL as $district)<option @selected(old('district', $address->district ?? 'Dhaka') === $district)>{{ $district }}</option>@endforeach</select>
        </div>
        <x-field name="area" label="Area or upazila" required :value="$address->area" />
        <x-field name="address" label="House, road and details" required :value="$address->address" class="sm:col-span-2" />
        <label class="flex items-center gap-2.5 sm:col-span-2"><input type="checkbox" name="is_default" value="1" class="check" @checked(old('is_default', $address->is_default))>Use as my default address</label>
        <div class="flex gap-3 sm:col-span-2"><button class="btn btn-primary">Save address</button><a href="{{ route('account.addresses.index') }}" class="btn btn-outline">Cancel</a></div>
    </form>
@endsection
