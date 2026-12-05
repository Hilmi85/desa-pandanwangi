@if ($paginator->hasPages())
    <nav class="admin-pagination" aria-label="Navigasi halaman">
        <p class="admin-pagination__summary">
            Menampilkan <strong>{{ number_format($paginator->firstItem(), 0, ',', '.') }}</strong>–<strong>{{ number_format($paginator->lastItem(), 0, ',', '.') }}</strong>
            dari <strong>{{ number_format($paginator->total(), 0, ',', '.') }}</strong>
        </p>
        <div class="admin-pagination__controls">
            @if ($paginator->onFirstPage())
                <span class="admin-pagination__step is-disabled" aria-disabled="true"><x-icon name="arrow-left" size="16" /> Sebelumnya</span>
            @else
                <a class="admin-pagination__step" href="{{ $paginator->previousPageUrl() }}" rel="prev"><x-icon name="arrow-left" size="16" /> Sebelumnya</a>
            @endif
            <span class="admin-pagination__pages">
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="admin-pagination__gap" aria-hidden="true">{{ $element }}</span>
                    @endif
                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span class="admin-pagination__page is-current" aria-current="page">{{ $page }}</span>
                            @else
                                <a class="admin-pagination__page" href="{{ $url }}" aria-label="Halaman {{ $page }}">{{ $page }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            </span>
            @if ($paginator->hasMorePages())
                <a class="admin-pagination__step" href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya <x-icon name="arrow-right" size="16" /></a>
            @else
                <span class="admin-pagination__step is-disabled" aria-disabled="true">Berikutnya <x-icon name="arrow-right" size="16" /></span>
            @endif
        </div>
    </nav>
@endif
