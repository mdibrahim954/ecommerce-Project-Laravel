@push('schema'){{ App\Support\Schema::script(App\Support\Schema::breadcrumbs($trail)) }}@endpush
<nav aria-label="Breadcrumb">
    <ol class="flex flex-wrap items-center gap-x-2 text-sm text-muted">
        <li><a href="{{ route('home') }}" class="inline-block py-1 hover:text-brand-600">Home</a></li>
        @foreach ($trail as $label => $url)
            <li aria-hidden="true">/</li>
            <li>@if ($url)<a href="{{ $url }}" class="inline-block py-1 hover:text-brand-600">{{ $label }}</a>@else<span aria-current="page" class="text-ink">{{ $label }}</span>@endif</li>
        @endforeach
    </ol>
</nav>
