<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $order->number }}</title>
    @fonts(['outfit'])
    @vite('resources/css/admin.css')
    <style>@media print { .no-print { display: none } body { background: #fff } }</style>
</head>
<body>
    <div class="mx-auto my-8 max-w-3xl bg-white p-8 sm:p-12 print:my-0 print:p-0">
        <div class="no-print mb-8 flex justify-end"><button type="button" class="btn btn-primary" onclick="window.print()"><x-icon name="print" />Print</button></div>
        <header class="flex flex-wrap justify-between gap-6 border-b border-gray-200 pb-6">
            <div class="text-gray-900"><x-logo /><p class="mt-3 text-gray-500">{{ setting('address') }}<br>{{ setting('phone') }}<br>{{ setting('email') }}</p></div>
            <div class="text-right"><h1 class="text-2xl font-semibold text-gray-900">Invoice</h1><p class="mt-2">{{ $order->number }}<br>{{ $order->created_at->format('j M Y') }}</p></div>
        </header>
        <section class="grid gap-6 py-6 sm:grid-cols-2"><div><h2 class="font-semibold text-gray-900">Bill to</h2><p class="mt-1">{{ $order->customer_name }}<br>{{ $order->phone }}<br>{{ $order->address }}, {{ $order->area }}, {{ $order->district }}</p></div><div class="sm:text-right"><h2 class="font-semibold text-gray-900">Payment</h2><p class="mt-1">{{ $order->payment_method->label() }}, {{ strtolower($order->payment_status->label()) }}@if ($order->transaction_id)<br>{{ $order->transaction_id }}@endif</p></div></section>
        <table class="w-full text-left"><thead><tr class="border-y border-gray-200"><th class="py-3 font-medium">Item</th><th class="py-3 text-right font-medium">Price</th><th class="py-3 text-right font-medium">Quantity</th><th class="py-3 text-right font-medium">Total</th></tr></thead><tbody>@foreach ($order->items as $item)<tr class="border-b border-gray-100"><td class="py-3">{{ $item->product_name }}<span class="block text-xs text-gray-500">{{ implode(', ', array_filter([$item->optionLabel(), $item->sku])) }}</span></td><td class="py-3 text-right">{{ money($item->price) }}</td><td class="py-3 text-right">{{ $item->quantity }}</td><td class="py-3 text-right">{{ money($item->total) }}</td></tr>@endforeach</tbody></table>
        <dl class="mt-6 ml-auto max-w-xs space-y-2"><div class="flex justify-between"><dt>Subtotal</dt><dd>{{ money($order->subtotal) }}</dd></div>@if ($order->discount > 0)<div class="flex justify-between"><dt>Discount</dt><dd>−{{ money($order->discount) }}</dd></div>@endif<div class="flex justify-between"><dt>Delivery</dt><dd>{{ $order->shipping === 0 ? 'Free' : money($order->shipping) }}</dd></div><div class="flex justify-between border-t border-gray-200 pt-2 text-lg font-semibold text-gray-900"><dt>Total</dt><dd>{{ money($order->total) }}</dd></div></dl>
        <p class="mt-10 text-center text-gray-500">Thank you for shopping with {{ setting('store_name') }}.</p>
    </div>
</body>
</html>
