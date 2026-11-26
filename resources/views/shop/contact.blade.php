@extends('layouts.shop')
@section('title', 'Contact us')
@section('description', 'Reach '.setting('store_name').' by phone, email or message for help with sizes, orders, exchanges and bulk purchases.')

@section('content')
    <div class="shell grid gap-10 py-12 lg:grid-cols-[1fr_1.3fr] lg:gap-16">
        <div>
            <h1 class="text-3xl sm:text-4xl">Contact us</h1>
            <p class="mt-3 max-w-md text-muted">Questions about a size, an order or a bulk purchase? Write to us and we reply within one working day.</p>
            <ul class="mt-8 space-y-4">
                <li class="flex gap-3"><x-icon name="phone" class="text-brand-600" /><a href="tel:{{ preg_replace('/[^\d+]/', '', setting('phone')) }}" class="hover:text-brand-600">{{ setting('phone') }}</a></li>
                <li class="flex gap-3"><x-icon name="mail" class="text-brand-600" /><a href="mailto:{{ setting('email') }}" class="hover:text-brand-600">{{ setting('email') }}</a></li>
                @if (setting('address'))<li class="flex gap-3"><x-icon name="pin" class="text-brand-600" />{{ setting('address') }}</li>@endif
            </ul>
        </div>
        <form method="POST" action="{{ route('contact.store') }}" class="grid gap-4 bg-lavender p-6 sm:grid-cols-2 sm:p-8">
            @csrf
            <x-field name="name" label="Name" required :value="auth()->user()?->name" autocomplete="name" />
            <x-field name="email" label="Email" type="email" required :value="auth()->user()?->email" autocomplete="email" />
            <x-field name="phone" label="Phone" type="tel" :value="auth()->user()?->phone" autocomplete="tel" />
            <x-field name="subject" label="Subject" required />
            <x-field name="message" label="Message" type="textarea" required class="sm:col-span-2" rows="6" />
            <button class="btn btn-primary sm:col-span-2">Send message</button>
        </form>
    </div>
@endsection
