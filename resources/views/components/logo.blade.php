@if (mb_strtolower(setting('store_name')) === 'nshop')
    <span {{ $attributes->merge(['class' => 'inline-flex items-center font-display text-[26px] leading-none font-extrabold tracking-[0.02em]']) }} role="img" aria-label="NShop">
        <span aria-hidden="true">NSH</span><svg class="mx-px size-[0.8em]" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="5.500"/><path d="M12 3a9 9 0 0 1 9 9" class="stroke-accent" stroke-width="5.500"/></svg><span aria-hidden="true">P</span>
    </span>
@else
    <span {{ $attributes->merge(['class' => 'font-display text-[26px] leading-none font-extrabold']) }}>{{ setting('store_name') }}</span>
@endif
