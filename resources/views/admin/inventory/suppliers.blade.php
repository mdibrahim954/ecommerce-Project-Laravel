@extends('layouts.admin')
@section('title', 'Suppliers')

@section('content')
    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
        <div class="card overflow-hidden">
            @if ($suppliers->isEmpty())
                <x-admin.empty icon="truck">Add the people you buy stock from.</x-admin.empty>
            @else
                <div class="overflow-x-auto"><table class="table"><thead><tr><th>Supplier</th><th>Contact</th><th>Purchases</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead><tbody>@foreach ($suppliers as $supplier)<tr><td class="font-medium text-gray-800 dark:text-white/90">{{ $supplier->name }}</td><td>{{ implode(', ', array_filter([$supplier->contact, $supplier->phone, $supplier->email])) ?: '–' }}</td><td>{{ $supplier->purchase_orders_count }}</td><td><x-badge :tone="$supplier->is_active ? 'green' : 'gray'">{{ $supplier->is_active ? 'Active' : 'Off' }}</x-badge></td><td class="text-right whitespace-nowrap"><a href="{{ route('admin.suppliers.edit', $supplier) }}" class="icon-btn" aria-label="Edit {{ $supplier->name }}"><x-icon name="edit" class="size-[18px]" /></a><x-admin.delete :action="route('admin.suppliers.destroy', $supplier)" :title="'Delete '.$supplier->name.'?'" /></td></tr>@endforeach</tbody></table></div>
            @endif
        </div>
        <form method="POST" action="{{ $editing->exists ? route('admin.suppliers.update', $editing) : route('admin.suppliers.store') }}" class="card space-y-4 p-5 sm:p-6">
            @csrf
            @if ($editing->exists) @method('PUT') @endif
            <h2 class="card-title">{{ $editing->exists ? 'Edit '.$editing->name : 'Add supplier' }}</h2>
            <x-field name="name" label="Name" required :value="$editing->name" maxlength="120" />
            <x-field name="contact" label="Contact person" :value="$editing->contact" />
            <x-field name="phone" label="Phone" type="tel" :value="$editing->phone" />
            <x-field name="email" label="Email" type="email" :value="$editing->email" />
            <x-field name="address" label="Address" :value="$editing->address" />
            <x-field name="note" label="Note" type="textarea" :value="$editing->note" style="height:auto" rows="3" />
            <x-admin.toggle name="is_active" label="Can be chosen for purchases" :checked="$editing->is_active" />
            <div class="flex gap-2"><button class="btn btn-primary">{{ $editing->exists ? 'Save supplier' : 'Add supplier' }}</button>@if ($editing->exists)<a href="{{ route('admin.suppliers.index') }}" class="btn btn-outline">Cancel</a>@endif</div>
        </form>
    </div>
@endsection
