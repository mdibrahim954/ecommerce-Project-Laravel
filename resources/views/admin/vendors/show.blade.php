@extends('layouts.admin')
@section('title', $vendor->name)
@section('back', route('admin.vendors.index'))
@section('actions')@if ($vendor->isApproved())<a href="{{ route('store.show', $vendor) }}" target="_blank" class="btn btn-outline"><x-icon name="eye" />View store</a>@endif<a href="{{ route('admin.products.index', ['vendor' => $vendor->id]) }}" class="btn btn-outline"><x-icon name="package" />Products ({{ $productCount }})</a>@endsection

@section('content')
    <dl class="mb-6 grid grid-cols-2 gap-4 xl:grid-cols-4">@foreach ([['Balance', $vendor->balance()], ['Not delivered yet', $vendor->upcomingEarnings()], ['Delivered sales', $sales], ['Commission earned', $commission]] as [$label, $value])<div class="card p-5"><dt class="text-gray-500 dark:text-gray-400">{{ $label }}</dt><dd class="mt-1 text-2xl font-bold text-gray-800 dark:text-white/90">{{ money($value) }}</dd></div>@endforeach</dl>
    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
        <div class="space-y-6">
            <section class="card overflow-hidden" aria-label="Account"><h2 class="card-title p-5 sm:px-6">Account</h2>
                @if ($transactions->isEmpty())<x-admin.empty icon="tag">Money movements will be listed here.</x-admin.empty>@else<div class="overflow-x-auto"><table class="table"><thead><tr><th>Type</th><th>When</th><th>Note</th><th class="text-right!">Amount</th></tr></thead><tbody>@foreach ($transactions as $transaction)<tr><td>{{ App\Models\VendorTransaction::TYPES[$transaction->type] }}</td><td>{{ $transaction->created_at->format('j M Y, g:i a') }}</td><td>{{ $transaction->note }}@if ($transaction->user)<span class="block text-xs text-gray-500">{{ $transaction->user->name }}</span>@endif</td><td @class(['text-right font-semibold', 'text-success' => $transaction->amount > 0, 'text-sale-deep' => $transaction->amount < 0])>{{ $transaction->amount < 0 ? '−' : '+' }}{{ money(abs($transaction->amount)) }}</td></tr>@endforeach</tbody></table></div><div class="p-5">{{ $transactions->links('partials.pagination') }}</div>@endif
            </section>
            <section class="card overflow-hidden" aria-label="Orders"><h2 class="card-title p-5 sm:px-6">Latest orders</h2>
                @if ($orders->isEmpty())<x-admin.empty icon="cart">No orders yet.</x-admin.empty>@else<div class="overflow-x-auto"><table class="table"><thead><tr><th>Order</th><th>Total</th><th>Commission</th><th>Earns</th><th>Status</th></tr></thead><tbody>@foreach ($orders as $part)<tr><td><a href="{{ route('admin.orders.show', $part->order) }}" class="font-medium text-brand-600 hover:underline dark:text-brand-300">{{ $part->number }}</a></td><td>{{ money($part->subtotal) }}</td><td>{{ money($part->commission) }}</td><td>{{ money($part->earning) }}</td><td><x-badge :tone="$part->status->tone()">{{ $part->status->label() }}</x-badge></td></tr>@endforeach</tbody></table></div>@endif
            </section>
        </div>
        <div class="space-y-6">
            <form method="POST" action="{{ route('admin.vendors.update', $vendor) }}" class="card space-y-4 p-5 sm:p-6">
                @csrf @method('PATCH')
                <h2 class="card-title">Store</h2>
                <x-field name="name" label="Store name" required :value="$vendor->name" maxlength="80" />
                <div><label for="status" class="field-label">Status</label><select id="status" name="status" class="field">@foreach (App\Enums\VendorStatus::cases() as $case)<option value="{{ $case->value }}" @selected(old('status', $vendor->status->value) === $case->value)>{{ $case->label() }}</option>@endforeach</select></div>
                <x-field name="status_note" label="Message to the seller" type="textarea" :value="$vendor->status_note" maxlength="500" style="height:auto" rows="3" hint="Sent by email when the status changes." />
                <x-field name="commission_rate" label="Commission (%)" type="number" min="0" max="90" step="0.01" :value="$vendor->commission_rate" :placeholder="setting('default_commission')" hint="Empty uses the default. Applies to new orders." />
                <button class="btn btn-primary w-full">Save seller</button>
            </form>
            <section class="card space-y-3 p-5 sm:p-6" aria-label="Contact"><h2 class="card-title">Contact</h2><p>{{ $vendor->user?->name ?? 'Owner removed' }}<br>{{ $vendor->email }}<br>{{ $vendor->phone }}<br>{{ $vendor->address }}, {{ $vendor->district }}</p><p><span class="block text-xs text-gray-500">Payout by {{ App\Models\Vendor::PAYOUT_METHODS[$vendor->payout_method] }}</span>{{ $vendor->payout_account ?: 'Not given' }}</p>@if ($vendor->description)<p class="whitespace-pre-line">{{ $vendor->description }}</p>@endif</section>
            <form method="POST" action="{{ route('admin.vendors.adjust', $vendor) }}" class="card space-y-4 p-5 sm:p-6">@csrf<h2 class="card-title">Adjust balance</h2><x-field name="amount" label="Amount (৳)" type="number" required hint="Use a minus sign to take money off." /><x-field name="reason" label="Reason" required maxlength="200" /><button class="btn btn-outline w-full">Adjust balance</button></form>
        </div>
    </div>
@endsection
