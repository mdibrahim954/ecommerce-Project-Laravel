<form method="GET" x-data @change="$el.requestSubmit()" class="divide-y divide-line border-y border-line">
    @if ($filters['q'] !== '')<input type="hidden" name="q" value="{{ $filters['q'] }}">@endif

    <fieldset class="py-5">
        <legend class="float-left mb-3 w-full font-display font-bold">Price</legend>
        <div class="clear-both flex items-center gap-2">
            <label class="sr-only" for="min">Lowest price</label>
            <input id="min" type="number" name="min" min="0" inputmode="numeric" value="{{ $filters['min'] }}" placeholder="৳{{ $facets['min'] }}" class="field min-h-10 px-3 text-sm">
            <span class="text-muted">to</span>
            <label class="sr-only" for="max">Highest price</label>
            <input id="max" type="number" name="max" min="0" inputmode="numeric" value="{{ $filters['max'] }}" placeholder="৳{{ $facets['max'] }}" class="field min-h-10 px-3 text-sm">
        </div>
    </fieldset>

    @if ($facets['types']->count() > 1)
        <fieldset class="py-5">
            <legend class="float-left mb-3 w-full font-display font-bold">Product type</legend>
            <div class="clear-both max-h-56 space-y-1 overflow-y-auto">
                @foreach ($facets['types'] as $type)
                    <label class="flex min-h-8 items-center gap-2.5 text-sm hover:text-brand-600"><input type="checkbox" name="type[]" value="{{ $type->slug }}" @checked(in_array($type->slug, $filters['types'], true)) class="check">{{ $type->name }} <span class="text-muted">({{ $type->products_count }})</span></label>
                @endforeach
            </div>
        </fieldset>
    @endif

    @foreach ($facets['attributes'] as $facet)
        <fieldset class="py-5">
            <legend class="float-left mb-3 w-full font-display font-bold">{{ $facet['attribute']->name }}</legend>
            <div class="clear-both max-h-56 space-y-1 overflow-y-auto">
                @foreach ($facet['values'] as $value)
                    <label class="flex min-h-8 items-center gap-2.5 text-sm hover:text-brand-600"><input type="checkbox" name="attr[{{ $facet['attribute']->slug }}][]" value="{{ $value->slug }}" @checked(in_array($value->slug, $filters['attributes'][$facet['attribute']->slug] ?? [], true)) class="check">@if ($facet['attribute']->type === 'color' && $value->color_hex)<span class="size-4 shrink-0 rounded-full border border-line" style="background:{{ $value->color_hex }}"></span>@endif{{ $value->name }} <span class="text-muted">({{ $value->total }})</span></label>
                @endforeach
            </div>
        </fieldset>
    @endforeach

    <div class="py-5">
        <label class="flex min-h-8 items-center gap-2.5 text-sm hover:text-brand-600"><input type="checkbox" name="in_stock" value="1" @checked($filters['in_stock']) class="check">In stock only</label>
    </div>

    <fieldset class="py-5">
        <legend class="float-left mb-3 w-full font-display font-bold">Sort by</legend>
        <div class="clear-both space-y-1">
            @foreach (App\Services\ProductCatalog::SORTS as $value => $label)
                <label class="flex min-h-8 items-center gap-2.5 text-sm hover:text-brand-600"><input type="radio" name="sort" value="{{ $value }}" @checked($filters['sort'] === $value) class="check">{{ $label }}</label>
            @endforeach
        </div>
    </fieldset>

    <noscript><button class="btn btn-primary my-4 w-full">Apply filters</button></noscript>
</form>
