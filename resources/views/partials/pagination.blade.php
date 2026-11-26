@if ($paginator->hasPages())
    <nav aria-label="Pages" class="flex flex-wrap items-center justify-center gap-1.5 text-sm">
        @if ($paginator->onFirstPage())
            <span class="grid size-10 place-items-center text-gray-300 dark:text-gray-600"><x-icon name="chevron-left" class="size-4" /></span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page" class="grid size-10 place-items-center rounded border border-line hover:border-brand-600 hover:text-brand-600 dark:border-gray-800"><x-icon name="chevron-left" class="size-4" /></a>
        @endif
        @foreach ($elements as $element)
            @if (is_string($element))<span class="px-1">{{ $element }}</span>@endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page === $paginator->currentPage())
                        <span aria-current="page" class="grid size-10 place-items-center rounded bg-brand-600 font-semibold text-white">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" aria-label="Page {{ $page }}" class="grid size-10 place-items-center rounded border border-line hover:border-brand-600 hover:text-brand-600 dark:border-gray-800">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page" class="grid size-10 place-items-center rounded border border-line hover:border-brand-600 hover:text-brand-600 dark:border-gray-800"><x-icon name="chevron-right" class="size-4" /></a>
        @else
            <span class="grid size-10 place-items-center text-gray-300 dark:text-gray-600"><x-icon name="chevron-right" class="size-4" /></span>
        @endif
    </nav>
@endif
