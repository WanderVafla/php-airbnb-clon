{{--
    Pagination links: Prev, page numbers and Next.
    Use it with $paginator->links('pagination.numbers'). Laravel passes $paginator and $elements:
    each element is an array of page => url, or the string "..." between two groups of pages.
    Texts: lang/en/layout.php (pagination).
--}}
@if ($paginator->hasPages())
    @php
        $linkClasses = 'inline-flex min-h-11 min-w-11 items-center justify-center rounded-md border border-stone-400 px-3 hover:bg-stone-200';
        $disabledClasses = 'inline-flex min-h-11 min-w-11 items-center justify-center rounded-md border border-stone-300 px-3 text-stone-400';
    @endphp

    <nav aria-label="{{ __('layout.pagination.label') }}" class="mt-auto flex flex-wrap justify-center gap-2 pt-2">
        @if ($paginator->onFirstPage())
            <span aria-disabled="true" class="{{ $disabledClasses }}">{{ __('layout.pagination.previous') }}</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $linkClasses }}">{{ __('layout.pagination.previous') }}</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span aria-hidden="true" class="inline-flex min-h-11 min-w-11 items-center justify-center">{{ $element }}</span>
            @else
                @foreach ($element as $page => $url)
                    @if ($page === $paginator->currentPage())
                        <span aria-current="page" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-md border border-stone-900 bg-stone-900 px-3 text-white">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" aria-label="{{ __('layout.pagination.page', ['page' => $page]) }}" class="{{ $linkClasses }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $linkClasses }}">{{ __('layout.pagination.next') }}</a>
        @else
            <span aria-disabled="true" class="{{ $disabledClasses }}">{{ __('layout.pagination.next') }}</span>
        @endif
    </nav>
@endif
