@extends('layouts.admin')
@section('title', 'Payouts')

@section('content')
    <nav class="no-scrollbar mb-4 flex gap-2 overflow-x-auto" aria-label="Payout status">@foreach (['pending' => 'Waiting', 'paid' => 'Paid', 'rejected' => 'Rejected'] as $value => $label)<a href="{{ route('admin.vendors.payouts', ['status' => $value]) }}" @class(['btn min-h-10 py-2', $status === $value ? 'btn-primary' : 'btn-outline'])>{{ $label }} ({{ $counts[$value] ?? 0 }})</a>@endforeach</nav>
    <div class="card divide-y divide-gray-100 dark:divide-gray-800">
        @forelse ($payouts as $payout)
            <article class="p-5 sm:px-6">
                <div class="flex flex-wrap items-center gap-x-6 gap-y-2"><div class="min-w-0 flex-1 basis-48"><a href="{{ route('admin.vendors.show', $payout->vendor) }}" class="font-medium text-gray-800 hover:text-brand-600 dark:text-white/90">{{ $payout->vendor->name }}</a><p class="text-xs text-gray-500">Asked {{ $payout->created_at->format('j M Y, g:i a') }}</p></div><p>{{ App\Models\Vendor::PAYOUT_METHODS[$payout->method] }}<span class="block text-xs text-gray-500">{{ $payout->account }}</span></p><p class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ money($payout->amount) }}</p><x-badge :tone="$payout->tone()">{{ ucfirst($payout->status) }}</x-badge></div>
                @if ($payout->status === 'pending')
                    <div class="mt-4 grid gap-3 lg:grid-cols-2">
                        <form method="POST" action="{{ route('admin.vendors.payouts.close', $payout) }}" class="flex gap-2">@csrf @method('PATCH')<input type="hidden" name="decision" value="paid"><input name="reference" required maxlength="100" aria-label="Payment reference" placeholder="Transaction reference" class="field"><button class="btn btn-primary">Mark paid</button></form>
                        <form method="POST" action="{{ route('admin.vendors.payouts.close', $payout) }}" class="flex gap-2">@csrf @method('PATCH')<input type="hidden" name="decision" value="rejected"><input name="note" required maxlength="500" aria-label="Reason" placeholder="Reason" class="field"><button class="btn btn-outline">Reject</button></form>
                    </div>
                @else<p class="mt-2 text-gray-500">{{ implode('. ', array_filter([$payout->reference, $payout->note])) }} {{ $payout->processor ? 'By '.$payout->processor->name : '' }} {{ $payout->processed_at?->format('j M Y') }}</p>@endif
            </article>
        @empty
            <x-admin.empty icon="tag">No payouts here.</x-admin.empty>
        @endforelse
    </div>
    <p class="mt-4 text-xs text-gray-500">Send the money yourself with bKash, Nagad or your bank, then record the reference here. Nothing is transferred automatically.</p>
    <div class="mt-6">{{ $payouts->links('partials.pagination') }}</div>
@endsection
