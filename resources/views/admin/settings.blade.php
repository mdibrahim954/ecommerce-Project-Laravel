@extends('layouts.admin')
@section('title', 'Settings')

@section('content')
    <form method="POST" action="{{ route('admin.settings.update') }}" class="max-w-5xl space-y-6">
        @csrf @method('PUT')
        <section class="card grid gap-5 p-5 sm:grid-cols-2 sm:p-6" aria-label="Store">
            <h2 class="card-title sm:col-span-2">Store</h2>
            <x-field name="store_name" label="Store name" required :value="$settings['store_name']" /><x-field name="tagline" label="Tagline" :value="$settings['tagline']" />
            <x-field name="announcement" label="Announcement bar" :value="$settings['announcement']" hint="Leave empty to hide the bar." /><x-field name="announcement_link" label="Announcement link" :value="$settings['announcement_link']" />
            <x-field name="phone" label="Phone" required :value="$settings['phone']" /><x-field name="email" label="Email" type="email" required :value="$settings['email']" />
            <x-field name="address" label="Address" :value="$settings['address']" /><x-field name="whatsapp" label="WhatsApp number" :value="$settings['whatsapp']" hint="Digits only with country code, like 8801712345678." />
        </section>
        <section class="card grid gap-5 p-5 sm:grid-cols-2 sm:p-6" aria-label="Delivery">
            <h2 class="card-title sm:col-span-2">Delivery</h2>
            <div><label for="inside_district" class="field-label">Home district</label><select id="inside_district" name="inside_district" class="field">@foreach (App\Support\Districts::ALL as $district)<option @selected(old('inside_district', $settings['inside_district']) === $district)>{{ $district }}</option>@endforeach</select></div>
            <x-field name="free_shipping_min" label="Free delivery from (৳)" type="number" min="0" required :value="$settings['free_shipping_min']" hint="Set 0 to always charge." />
            <x-field name="shipping_inside" label="Charge inside home district (৳)" type="number" min="0" required :value="$settings['shipping_inside']" /><x-field name="shipping_outside" label="Charge elsewhere (৳)" type="number" min="0" required :value="$settings['shipping_outside']" />
        </section>
        <section class="card grid gap-5 p-5 sm:grid-cols-2 sm:p-6" aria-label="Payment and reporting">
            <h2 class="card-title sm:col-span-2">Payment and reporting</h2>
            <x-field name="bkash_number" label="bKash number" :value="$settings['bkash_number']" /><x-field name="nagad_number" label="Nagad number" :value="$settings['nagad_number']" />
            <x-field name="monthly_target" label="Monthly sales target (৳)" type="number" min="0" required :value="$settings['monthly_target']" /><x-field name="low_stock_level" label="Low stock warning at" type="number" min="0" required :value="$settings['low_stock_level']" />
        </section>
        <section class="card grid gap-5 p-5 sm:grid-cols-2 sm:p-6" aria-label="Social links">
            <h2 class="card-title sm:col-span-2">Social links</h2>
            @foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'tiktok' => 'TikTok'] as $network => $label)<x-field :name="$network" :label="$label" type="url" :value="$settings[$network]" />@endforeach
        </section>
        <section class="card grid gap-5 p-5 sm:grid-cols-2 sm:p-6" aria-label="Marketplace">
            <h2 class="card-title sm:col-span-2">Marketplace</h2>
            <div class="sm:col-span-2"><x-admin.toggle name="marketplace_enabled" label="Other sellers can sell here" :checked="$settings['marketplace_enabled'] === '1'" hint="When off, seller stores and their products are hidden." /></div>
            <x-field name="default_commission" label="Commission (%)" type="number" min="0" max="90" step="0.01" required :value="$settings['default_commission']" hint="Can be set differently for each seller." />
            <x-field name="min_payout" label="Smallest payout (৳)" type="number" min="0" required :value="$settings['min_payout']" />
            <x-admin.toggle name="vendor_auto_approve" label="Open new stores without review" :checked="$settings['vendor_auto_approve'] === '1'" />
            <x-admin.toggle name="vendor_product_auto_approve" label="Publish seller products without review" :checked="$settings['vendor_product_auto_approve'] === '1'" />
        </section>
        <section class="card grid gap-5 p-5 sm:grid-cols-2 sm:p-6" aria-label="Live chat">
            <h2 class="card-title sm:col-span-2">Live chat</h2>
            <div class="sm:col-span-2"><x-admin.toggle name="chat_enabled" label="Show live chat in the store" :checked="$settings['chat_enabled'] === '1'" /></div>
            <x-field name="chat_title" label="Button text" required :value="$settings['chat_title']" maxlength="40" class="sm:col-span-2" />
            <x-field name="chat_welcome" label="Greeting when somebody is available" type="textarea" required :value="$settings['chat_welcome']" maxlength="300" style="height:auto" rows="2" />
            <x-field name="chat_offline" label="Greeting when everyone is away" type="textarea" required :value="$settings['chat_offline']" maxlength="300" style="height:auto" rows="2" />
        </section>
        <section class="card grid gap-5 p-5 sm:grid-cols-2 sm:p-6" aria-label="Search engines">
            <div class="sm:col-span-2"><h2 class="card-title">Search engines (SEO)</h2><p class="mt-1 text-gray-500 dark:text-gray-400">Submit <a href="{{ route('sitemap') }}" target="_blank" class="text-brand-600 underline dark:text-brand-300">{{ route('sitemap') }}</a> in Google Search Console.</p></div>
            <x-field name="meta_title" label="Home page title" :value="$settings['meta_title']" maxlength="70" hint="Up to 60 characters. Uses the store name and tagline when empty." />
            <x-field name="google_analytics_id" label="Google Analytics ID" :value="$settings['google_analytics_id']" placeholder="G-ABC123XYZ" hint="Starts counting once the site is live." />
            <x-field name="meta_description" label="Home page description" type="textarea" :value="$settings['meta_description']" maxlength="170" class="sm:col-span-2" style="height:auto" rows="2" hint="Up to 160 characters, shown under the title in search results." />
            <x-field name="google_verification" label="Google Search Console code" :value="$settings['google_verification']" hint="Only the code inside content=&quot;…&quot;." />
            <x-field name="bing_verification" label="Bing Webmaster code" :value="$settings['bing_verification']" />
        </section>
        <button class="btn btn-primary">Save settings</button>
    </form>
@endsection
