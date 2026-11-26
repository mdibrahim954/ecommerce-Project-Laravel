<footer class="mt-16 bg-ink text-sm text-gray-300">
    <div class="shell grid gap-10 py-12 sm:grid-cols-2 lg:grid-cols-[1.6fr_1fr_1fr_1.6fr] lg:gap-14">
        <div>
            <x-logo class="text-white" />
            <p class="mt-4 max-w-xs">{{ setting('tagline') }}</p>
            <ul class="mt-4 space-y-2">
                <li class="flex gap-2.5"><x-icon name="phone" class="mt-0.5 size-4 text-brand-300" /><a href="tel:{{ preg_replace('/[^\d+]/', '', setting('phone')) }}" class="hover:text-white">{{ setting('phone') }}</a></li>
                <li class="flex gap-2.5"><x-icon name="mail" class="mt-0.5 size-4 text-brand-300" /><a href="mailto:{{ setting('email') }}" class="hover:text-white">{{ setting('email') }}</a></li>
                @if (setting('address'))<li class="flex gap-2.5"><x-icon name="pin" class="mt-0.5 size-4 text-brand-300" /><span>{{ setting('address') }}</span></li>@endif
            </ul>
            <ul class="mt-5 flex gap-2">
                @foreach (['facebook', 'instagram', 'youtube', 'tiktok'] as $network)
                    @if (setting($network))
                        <li><a href="{{ setting($network) }}" target="_blank" rel="noopener noreferrer" aria-label="{{ ucfirst($network) }}" class="grid size-10 place-items-center rounded-full border border-white/20 hover:border-brand-400 hover:text-white"><x-icon :name="$network" class="size-[18px]" /></a></li>
                    @endif
                @endforeach
            </ul>
        </div>

        <nav aria-label="Information">
            <h2 class="text-base text-white">Information</h2>
            <ul class="mt-4 space-y-2.5">
                @foreach ($footerPages->get('information', []) as $footerPage)
                    <li><a href="{{ route('page.show', $footerPage) }}" class="hover:text-white">{{ $footerPage->title }}</a></li>
                @endforeach
                <li><a href="{{ route('contact') }}" class="hover:text-white">Contact us</a></li>
            </ul>
        </nav>

        <nav aria-label="More">
            <h2 class="text-base text-white">More</h2>
            <ul class="mt-4 space-y-2.5">
                <li><a href="{{ route('track') }}" class="hover:text-white">Track order</a></li>
                @if (setting('marketplace_enabled') === '1')<li><a href="{{ route('stores') }}" class="hover:text-white">Stores</a></li><li><a href="{{ route('sell') }}" class="hover:text-white">Sell with us</a></li>@endif
                @foreach ($footerPages->get('more', []) as $footerPage)
                    <li><a href="{{ route('page.show', $footerPage) }}" class="hover:text-white">{{ $footerPage->title }}</a></li>
                @endforeach
            </ul>
        </nav>

        <div>
            <h2 class="text-base text-white">Newsletter</h2>
            <p class="mt-4">Be the first to know about new collections.</p>
            <form method="POST" action="{{ route('newsletter.store') }}" class="mt-4">
                @csrf
                <div class="flex border border-white/25 focus-within:border-brand-400">
                    <label for="newsletter_email" class="sr-only">Email</label>
                    <input id="newsletter_email" type="email" name="newsletter_email" value="{{ old('newsletter_email') }}" required placeholder="Enter your email" autocomplete="email" class="min-h-12 min-w-0 flex-1 bg-transparent px-4 text-white placeholder:text-gray-400 focus:outline-none">
                    <button type="submit" class="grid w-13 place-items-center bg-brand-600 text-white hover:bg-brand-500" aria-label="Subscribe"><x-icon name="arrow-right" /></button>
                </div>
                @foreach ($errors->newsletter->all() as $message)
                    <p class="mt-2 text-red-300">{{ $message }}</p>
                @endforeach
                <label class="mt-3 flex items-start gap-2.5">
                    <input type="checkbox" name="consent" value="1" required class="check mt-0.5">
                    <span>By subscribing you agree to the <a href="{{ url('/page/terms-and-conditions') }}" class="underline hover:text-white">terms</a> and <a href="{{ url('/page/privacy-policy') }}" class="underline hover:text-white">privacy policy</a>.</span>
                </label>
            </form>
        </div>
    </div>
    <div class="border-t border-white/12">
        <div class="shell flex flex-col items-center justify-between gap-2 py-5 sm:flex-row">
            <p>© {{ date('Y') }} {{ setting('store_name') }}. All rights reserved.</p>
            <p>Cash on delivery, bKash and Nagad accepted</p>
        </div>
    </div>
</footer>
