@php
    $cardTitle = $item->title ?? $item->name ?? 'Informasi desa';
    $cardUrl = match ($kind) {
        'news' => route('news.show', ['slug' => $item->slug]),
        'announcement' => route('announcements.show', ['slug' => $item->slug]),
        'event' => route('agenda.show', ['slug' => $item->slug]),
        'gallery' => route('gallery.show', ['slug' => $item->slug]),
        'service' => route('services.show', ['slug' => $item->slug]),
        'potential' => route('potentials.show', ['slug' => $item->slug]),
        'document' => route('documents.show', ['slug' => $item->slug]),
        default => '#',
    };
    $cardMedia = $item->thumbnail ?? $item->coverMedia ?? null;
    $cardIcon = match ($kind) {
        'news', 'announcement' => 'book-open',
        'event' => 'calendar',
        'gallery' => 'image',
        'service' => 'building',
        'potential' => 'leaf',
        'document' => 'file-text',
        default => 'circle-help',
    };
    $cardSearchText = \Illuminate\Support\Str::lower($cardTitle.' '.strip_tags((string) ($item->short_description ?? $item->excerpt ?? $item->description ?? '')));
    $showNewsMetrics = $kind === 'news' && request()->routeIs('news.index');
@endphp
<article class="content-card content-card--{{ $kind }}" data-live-item data-search-text="{{ $cardSearchText }}">
    <a class="content-card__link" href="{{ $cardUrl }}">
    @if ($cardMedia)
        <span class="content-card__media">
            <img src="{{ $cardMedia->url('medium') }}" @if($cardMedia->url('webp') !== $cardMedia->url()) srcset="{{ $cardMedia->url('webp') }} 800w, {{ $cardMedia->url('medium') }} 480w" @endif sizes="(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 33vw" alt="{{ $cardMedia->alt_text ?: $cardTitle }}" width="{{ $cardMedia->width ?: 800 }}" height="{{ $cardMedia->height ?: 520 }}" loading="lazy" decoding="async">
        </span>
    @else
        <span class="content-card__media content-card__media--empty" aria-hidden="true"><span><x-icon :name="$cardIcon" size="40" />{{ $kind === 'event' ? 'Agenda Desa' : 'Informasi Desa' }}</span></span>
    @endif
    <div class="content-card__body">
        @if ($kind === 'event')<div class="event-date"><strong>{{ $item->start_at->timezone('Asia/Jakarta')->format('d') }}</strong><span>{{ $item->start_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('M') }}</span></div>@endif
        @if ($kind === 'service')<span class="service-icon"><x-icon :name="$item->icon ?: 'building'" size="22" /></span>@endif
        <div class="content-card__meta">
            @if (isset($item->category) && $item->category)<span>{{ $item->category->name }}</span>@endif
            @if (($kind === 'news' || $kind === 'announcement') && $item->published_at)
                <time datetime="{{ $item->published_at->toIso8601String() }}">
                    @if ($showNewsMetrics)
                        Diterbitkan {{ $item->published_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y · H.i') }} WIB
                    @else
                        {{ $item->published_at->locale('id')->translatedFormat('d M Y') }}
                    @endif
                </time>
            @elseif($kind === 'gallery' && $item->event_date)
                <time datetime="{{ $item->event_date->toDateString() }}">{{ $item->event_date->locale('id')->translatedFormat('d M Y') }}</time>
            @endif
            @if ($kind === 'announcement' && $item->is_pinned)<span class="badge badge--important">Penting</span>@endif
        </div>
        <h3>{{ $cardTitle }}</h3>
        @if ($kind === 'event')
            <p class="content-card__summary"><span class="badge"><x-icon name="calendar" size="16" />{{ ucfirst($item->displayStatus()) }}</span> <time datetime="{{ $item->start_at->toIso8601String() }}">{{ $item->start_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('D, d M Y · H.i') }} WIB</time>@if($item->location_name) · {{ $item->location_name }}@endif</p>
        @elseif ($kind === 'service')
            <p class="content-card__summary">{{ \Illuminate\Support\Str::limit(strip_tags($item->short_description ?: $item->description), 105) }}</p>
            <p class="content-card__small">{{ $item->estimated_time ?: 'Waktu mengikuti ketentuan kantor' }} · {{ $item->cost_info ?: 'Informasi biaya tersedia di kantor desa' }}</p>
        @elseif ($kind === 'potential')
            <p class="content-card__summary">{{ \Illuminate\Support\Str::limit(strip_tags($item->description), 105) }}</p>
            @if ($item->type->value === 'tourism' && $item->ticket_info)<p class="content-card__small">{{ $item->ticket_info }}</p>@elseif($item->price_note || $item->price_min)<p class="content-card__small">{{ $item->price_note ?: 'Rp '.number_format((float) $item->price_min, 0, ',', '.') }}</p>@endif
        @elseif ($kind === 'gallery')
            @php($galleryItemCount = (int) ($item->items_count ?? $item->items->count()))
            <p class="content-card__summary"><x-icon name="image" size="16" /> {{ $galleryItemCount > 0 ? $galleryItemCount.' foto atau video' : 'Lihat album kegiatan' }}</p>
        @elseif ($kind === 'document')
            <p class="content-card__summary">{{ $item->document_number ?: 'Dokumen publik' }} · {{ $item->year }}</p>
        @else
            <p class="content-card__summary">{{ \Illuminate\Support\Str::limit(strip_tags($item->excerpt ?: ($item->content ?? $item->description ?? '')), 125) }}</p>
            @if ($showNewsMetrics)
                <div class="content-card__news-meta" aria-label="Informasi berita">
                    <span class="content-card__news-author"><x-icon name="users" size="15" /> Oleh {{ $item->author?->name ?? 'Pengunggah belum tercatat' }}</span>
                    <span class="content-card__news-views"><x-icon name="eye" size="15" /> {{ number_format((int) ($item->views_count ?? 0), 0, ',', '.') }} kali dilihat</span>
                </div>
            @endif
        @endif
    </div>
    </a>
</article>
