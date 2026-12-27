@if ($paginator->hasPages())
    <nav class="nova-pagination" role="navigation" aria-label="صفحه‌بندی کالاها">
        <p class="nova-pagination-summary">نمایش {{ \App\Support\Fa::digits($paginator->firstItem() ?? 0) }} تا {{ \App\Support\Fa::digits($paginator->lastItem() ?? 0) }} از {{ \App\Support\Fa::digits($paginator->total()) }} کالا</p>

        <div class="nova-pagination-pages">
            {{-- Previous Page Link (in RTL, "previous" points right) --}}
            @if ($paginator->onFirstPage())
                <span class="nova-page-btn nova-page-nav is-disabled" aria-disabled="true">
                    <span aria-hidden="true">→</span> قبلی
                </span>
            @else
                <a class="nova-page-btn nova-page-nav" href="{{ $paginator->previousPageUrl() }}" rel="prev">
                    <span aria-hidden="true">→</span> قبلی
                </a>
            @endif

            {{-- Pagination Elements --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="nova-page-ellipsis" aria-hidden="true">…</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="nova-page-btn is-active" aria-current="page">{{ \App\Support\Fa::digits($page) }}</span>
                        @else
                            <a class="nova-page-btn" href="{{ $url }}" aria-label="رفتن به صفحه‌ی {{ \App\Support\Fa::digits($page) }}">{{ \App\Support\Fa::digits($page) }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next Page Link (in RTL, "next" points left) --}}
            @if ($paginator->hasMorePages())
                <a class="nova-page-btn nova-page-nav" href="{{ $paginator->nextPageUrl() }}" rel="next">
                    بعدی <span aria-hidden="true">←</span>
                </a>
            @else
                <span class="nova-page-btn nova-page-nav is-disabled" aria-disabled="true">
                    بعدی <span aria-hidden="true">←</span>
                </span>
            @endif
        </div>
    </nav>
@endif
