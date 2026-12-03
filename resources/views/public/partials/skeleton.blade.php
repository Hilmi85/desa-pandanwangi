<div class="loading-state" role="status" aria-label="{{ $label ?? 'Memuat informasi' }}">
    <span class="sr-only">{{ $label ?? 'Memuat informasi' }}</span>
    <div class="skeleton loading-state__title"></div>
    <div class="loading-state__grid">
        @for ($index = 0; $index < ($count ?? 3); $index++)
            <article class="loading-state__card" aria-hidden="true"><div class="skeleton loading-state__image"></div><div class="skeleton loading-state__line"></div><div class="skeleton loading-state__line loading-state__line--short"></div></article>
        @endfor
    </div>
</div>
