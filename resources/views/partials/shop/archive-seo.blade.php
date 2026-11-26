@section('title', $filters['q'] !== '' ? 'Results for '.$filters['q'] : $title)
@section('meta_title', $category?->meta_title ?: '')
@section('description', $category?->meta_description ?: (($category?->description ?? ($vendor ?? null)?->description) ?: 'Shop '.$title.' online at '.setting('store_name').'. '.$products->total().' '.Str::plural('style', $products->total()).', cash on delivery across Bangladesh.'))
@if ($products->isNotEmpty())
    @section('og_image', $products->first()->imageUrl(1200))
@endif
@if ($products->isEmpty() || request()->routeIs('search') || array_diff(array_keys(request()->query()), ['page']) !== [])
    @section('robots', 'noindex, follow')
@endif
@push('head')
    @if ($products->previousPageUrl())<link rel="prev" href="{{ $products->previousPageUrl() }}">@endif
    @if ($products->nextPageUrl())<link rel="next" href="{{ $products->nextPageUrl() }}">@endif
@endpush
@if ($products->isNotEmpty())
    @push('schema'){{ App\Support\Schema::script(App\Support\Schema::collection($title, url()->current(), $products->getCollection())) }}@endpush
@endif
