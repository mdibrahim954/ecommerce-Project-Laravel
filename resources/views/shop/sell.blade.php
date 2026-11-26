@extends('layouts.shop')
@section('title', 'Sell with us')
@section('description', 'Open your own store on '.setting('store_name').'. List products, ship orders and get paid by bKash, Nagad or bank.')

@section('content')
    <div class="shell grid gap-10 py-10 lg:grid-cols-[1fr_1.2fr] lg:gap-16">
        <div>
            <h1 class="text-3xl sm:text-4xl">Sell with us</h1>
            <p class="mt-3 max-w-md text-muted">Open a store on {{ setting('store_name') }} and reach our shoppers in all 64 districts.</p>
            <ul class="mt-8 space-y-5">
                @foreach ([['home', 'Your own store page', 'With your logo, banner and products.'], ['truck', 'You pack and ship', 'We send you each order with the delivery address.'], ['tag', rtrim(rtrim(setting('default_commission'), '0'), '.').'% commission', 'Only when something sells. No monthly fee.'], ['check', 'Get paid by bKash, Nagad or bank', 'Earnings arrive in your balance once an order is delivered.']] as [$icon, $title, $text])
                    <li class="flex gap-4"><span class="grid size-11 shrink-0 place-items-center rounded-full bg-brand-100 text-brand-700"><x-icon :name="$icon" /></span><span><strong class="block font-semibold">{{ $title }}</strong><span class="text-sm text-muted">{{ $text }}</span></span></li>
                @endforeach
            </ul>
        </div>
        <div class="self-start bg-lavender p-6 sm:p-8">
            @if ($vendor)
                <h2 class="text-xl">{{ $vendor->name }}</h2>
                <p class="mt-3">{{ ['pending' => 'We are reviewing your application and will email you soon.', 'rejected' => 'Your application was not accepted.', 'suspended' => 'Your store is paused and hidden from shoppers.'][$vendor->status->value] }}</p>
                @if ($vendor->status_note)<p class="mt-3 bg-white p-4 text-sm">{{ $vendor->status_note }}</p>@endif
                <a href="{{ route('contact') }}" class="btn btn-outline mt-5">Contact us</a>
            @elseif (auth()->guest())
                <h2 class="text-xl">Start with an account</h2><p class="mt-2 text-muted">Sign in or create an account, then come back to this page to apply.</p>
                <div class="mt-5 flex flex-wrap gap-3"><a href="{{ route('register') }}" class="btn btn-primary">Create account</a><a href="{{ route('login') }}" class="btn btn-outline">Sign in</a></div>
            @elseif (auth()->user()->isStaff())
                <p>Staff accounts cannot be sellers. Use a customer account to apply.</p>
            @else
                <h2 class="text-xl">Apply to sell</h2>
                <form method="POST" action="{{ route('sell.store') }}" class="mt-5 grid gap-4 sm:grid-cols-2">
                    @csrf
                    @include('partials.vendor-fields', ['vendor' => null, 'defaults' => ['phone' => auth()->user()->phone, 'email' => auth()->user()->email]])
                    <div class="sm:col-span-2"><label class="flex items-start gap-2.5 text-sm"><input type="checkbox" name="terms" value="1" required class="check mt-0.5"><span>I agree to the <a href="{{ url('/page/terms-and-conditions') }}" class="text-brand-600 underline">terms</a> and the commission above.</span></label>@error('terms')<p class="mt-1.5 text-sm text-sale-deep">{{ $message }}</p>@enderror</div>
                    <button class="btn btn-primary sm:col-span-2">Send application</button>
                </form>
            @endif
        </div>
    </div>
@endsection
