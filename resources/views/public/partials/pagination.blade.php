@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Paginasi">
        @if ($paginator->onFirstPage())<span class="pagination__disabled" aria-disabled="true"><x-icon name="arrow-left" size="18" /> Sebelumnya</span>@else<a href="{{ $paginator->previousPageUrl() }}" rel="prev"><x-icon name="arrow-left" size="18" /> Sebelumnya</a>@endif
        <div class="pagination__pages">
            @foreach ($paginator->getUrlRange(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2)) as $page => $url)
                @if ($page === $paginator->currentPage())<span aria-current="page">{{ $page }}</span>@else<a href="{{ $url }}">{{ $page }}</a>@endif
            @endforeach
        </div>
        @if ($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya <x-icon name="arrow-right" size="18" /></a>@else<span class="pagination__disabled" aria-disabled="true">Berikutnya <x-icon name="arrow-right" size="18" /></span>@endif
    </nav>
@endif
