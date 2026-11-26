@extends('layouts.account')
@section('title', 'Addresses')
@section('actions')<a href="{{ route('account.addresses.create') }}" class="btn btn-sm btn-primary"><x-icon name="plus" />Add address</a>@endsection

@section('account')
    <div class="grid gap-4 md:grid-cols-2">
        @forelse ($addresses as $address)
            <div class="border border-line p-5">
                <p class="flex items-center gap-2 font-semibold">{{ $address->label }} @if ($address->is_default)<x-badge tone="brand">Default</x-badge>@endif</p>
                <p class="mt-2">{{ $address->name }}<br>{{ $address->phone }}<br>{{ $address->address }}, {{ $address->area }}, {{ $address->district }}</p>
                <div class="mt-4 flex gap-4 text-sm"><a href="{{ route('account.addresses.edit', $address) }}" class="text-brand-600 underline">Edit</a><form method="POST" action="{{ route('account.addresses.destroy', $address) }}">@csrf @method('DELETE')<button class="text-sale-deep underline">Delete</button></form></div>
            </div>
        @empty
            <p class="text-muted">Add an address to fill in checkout automatically.</p>
        @endforelse
    </div>
@endsection
