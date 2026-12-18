@if ($paginator->hasPages())
    <nav class="erp-pager" role="navigation" aria-label="Pagination Navigation">
        <div class="erp-pager-info">
            Showing {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} of {{ $paginator->total() }}
        </div>
        <div class="erp-pager-links">
            @if ($paginator->onFirstPage())
                <span class="page-pill disabled" aria-disabled="true">‹</span>
            @else
                <a class="page-pill" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous">‹</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="page-pill disabled" aria-disabled="true">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="page-pill active" aria-current="page">{{ $page }}</span>
                        @else
                            <a class="page-pill" href="{{ $url }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a class="page-pill" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next">›</a>
            @else
                <span class="page-pill disabled" aria-disabled="true">›</span>
            @endif
        </div>
    </nav>
@endif
