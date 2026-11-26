@php
    $active = collect([
        ...array_map(fn ($slug) => ['type', $slug, $facets['types']->firstWhere('slug', $slug)?->name ?? $slug], $filters['types']),
        ...collect($filters['attributes'])->flatMap(fn ($slugs, $attribute) => array_map(fn ($slug) => ['attr.'.$attribute, $slug, $facets['attributes']->first(fn ($facet) => $facet['attribute']->slug === $attribute)['values']?->firstWhere('slug', $slug)?->name ?? $slug], $slugs))->all(),
    ]);

    if ($filters['min'] !== null) {
        $active->push(['min', null, 'From '.money($filters['min'])]);
    }

    if ($filters['max'] !== null) {
        $active->push(['max', null, 'Up to '.money($filters['max'])]);
    }

    if ($filters['in_stock']) {
        $active->push(['in_stock', null, 'In stock']);
    }

    $without = function (string $key, ?string $value): string {
        $query = request()->query();
        unset($query['page']);

        if ($value === null) {
            unset($query[$key]);
        } else {
            Illuminate\Support\Arr::set($query, $key, array_values(array_diff((array) Illuminate\Support\Arr::get($query, $key, []), [$value])));
        }

        return url()->current().($query === [] ? '' : '?'.http_build_query($query));
    };
@endphp
@if ($active->isNotEmpty())
    <ul class="mb-6 flex flex-wrap items-center gap-2">
        @foreach ($active as [$key, $value, $label])
            <li><a href="{{ $without($key, $value) }}" class="inline-flex min-h-9 items-center gap-2 rounded-full bg-brand-100 px-3.5 text-sm font-medium text-brand-700 hover:bg-brand-200" aria-label="Remove filter {{ $label }}">{{ $label }}<x-icon name="close" class="size-3.5" /></a></li>
        @endforeach
        <li><a href="{{ url()->current() }}{{ $filters['q'] !== '' ? '?q='.urlencode($filters['q']) : '' }}" class="inline-flex min-h-9 items-center px-2 text-sm text-muted underline hover:text-brand-600">Clear all</a></li>
    </ul>
@endif
