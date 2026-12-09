@extends('layouts.main')

@section('content')
    <article class="detail-page detail-page--{{ $kind }}">
        <header class="detail-heading">
            <p class="eyebrow">{{ $label }}</p>
            @if (in_array($kind, ['post', 'announcement'], true) && $item->category)<a class="category-link" href="{{ route($kind === 'post' ? 'news.index' : 'announcements.index', ['kategori' => $item->category->slug]) }}">{{ $item->category->name }}</a>@endif
            <h1>{{ $title }}</h1>
            @if (in_array($kind, ['post', 'announcement'], true))
                <div class="detail-meta"><time datetime="{{ $item->published_at?->toIso8601String() }}">{{ $item->published_at?->locale('id')->translatedFormat('l, d F Y') }}</time>@if($item->author)<span>Oleh {{ $item->author->name }}</span>@endif<span>{{ $readingMinutes }} menit baca</span></div>
            @elseif ($kind === 'event')
                <div class="detail-meta"><span>{{ $item->start_at->locale('id')->translatedFormat('l, d F Y') }}</span><span>{{ $item->is_all_day ? 'Sepanjang hari' : $item->start_at->format('H.i').' WIB' }}</span><span class="badge">{{ ucfirst($item->displayStatus()) }}</span></div>
            @endif
        </header>

        @if (($kind === 'post' || $kind === 'announcement') && $item->thumbnail)
            <figure class="detail-cover"><img src="{{ $item->thumbnail->url('medium') }}" @if($item->thumbnail->url('webp') !== $item->thumbnail->url()) srcset="{{ $item->thumbnail->url('webp') }} 1200w, {{ $item->thumbnail->url('medium') }} 640w" @endif sizes="100vw" alt="{{ $item->thumbnail->alt_text ?: $title }}" width="{{ $item->thumbnail->width ?: 1200 }}" height="{{ $item->thumbnail->height ?: 720 }}" fetchpriority="high"></figure>
        @elseif ($kind === 'event' && $item->thumbnail)
            <figure class="detail-cover"><img src="{{ $item->thumbnail->url('medium') }}" alt="{{ $item->thumbnail->alt_text ?: $title }}" width="{{ $item->thumbnail->width ?: 1200 }}" height="{{ $item->thumbnail->height ?: 720 }}" fetchpriority="high"></figure>
        @endif

        @if (in_array($kind, ['post', 'announcement'], true))
            <div class="detail-columns"><div class="article-body">@if(filled($item->content)){!! $richText->sanitize($item->content) !!}@else<p>Isi informasi belum tersedia.</p>@endif</div>
                <aside class="article-aside">
                    <div class="share-card {{ $kind === 'announcement' ? 'no-print' : '' }}">
                        @include('public.partials.share', ['title' => $title, 'canonical' => $canonical])
                        @if ($kind === 'announcement')
                            <div class="announcement-tools__print">
                                <button class="button button--secondary button--full" type="button" data-print><x-icon name="printer" size="18" /> Cetak pengumuman</button>
                            </div>
                        @endif
                    </div>
                    @if($item->tags->isNotEmpty())<section class="sidebar-panel"><h2>Topik terkait</h2><ul class="sidebar-chips">@foreach($item->tags as $tag)<li><a href="{{ route($kind === 'post' ? 'news.index' : 'announcements.index', ['tag' => $tag->slug]) }}">#{{ $tag->name }}</a></li>@endforeach</ul></section>@endif
                </aside>
            </div>
            @if ($previous || $next)<nav class="story-navigation" aria-label="Navigasi berita">@if($previous)<a href="{{ route($kind === 'post' ? 'news.show' : 'announcements.show', ['slug' => $previous->slug]) }}"><small>Sebelumnya</small><strong>{{ $previous->title }}</strong></a>@else<span></span>@endif @if($next)<a href="{{ route($kind === 'post' ? 'news.show' : 'announcements.show', ['slug' => $next->slug]) }}"><small>Berikutnya</small><strong>{{ $next->title }}</strong></a>@endif</nav>@endif
        @elseif ($kind === 'event')
            <div class="detail-columns"><div class="detail-main">
                <section class="info-panel"><h2>Waktu dan lokasi</h2><dl class="definition-list"><div><dt>Mulai</dt><dd>{{ $item->start_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('l, d F Y') }}{{ $item->is_all_day ? '' : ' · '.$item->start_at->timezone('Asia/Jakarta')->format('H.i').' WIB' }}</dd></div>@if($item->end_at)<div><dt>Selesai</dt><dd>{{ $item->end_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('l, d F Y') }}{{ $item->is_all_day ? '' : ' · '.$item->end_at->timezone('Asia/Jakarta')->format('H.i').' WIB' }}</dd></div>@endif @if($item->location_name)<div><dt>Lokasi</dt><dd>{{ $item->location_name }}</dd></div>@endif @if($item->organizer)<div><dt>Penyelenggara</dt><dd>{{ $item->organizer }}</dd></div>@endif @if($item->contact_person)<div><dt>Narahubung</dt><dd>{{ $item->contact_person }}</dd></div>@endif</dl>
                    @if ($item->location_lat && $item->location_lng)<div class="map-frame"><iframe src="https://www.google.com/maps?q={{ $item->location_lat }},{{ $item->location_lng }}&output=embed" title="Peta lokasi {{ $item->location_name ?: $item->title }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div><a class="text-link" href="https://www.google.com/maps/search/?api=1&query={{ $item->location_lat }},{{ $item->location_lng }}" target="_blank" rel="noopener noreferrer">Buka lokasi di Google Maps <x-icon name="arrow-up-right" size="18" /></a>@endif
                    @php($calStart = $item->start_at->timezone('Asia/Jakarta')->format('Ymd\THis')) @php($calEnd = ($item->end_at ?: $item->start_at->copy()->addHour())->timezone('Asia/Jakarta')->format('Ymd\THis'))
                    <div class="button-row"><a class="button button--primary" href="{{ route('agenda.calendar', ['slug' => $item->slug]) }}">Tambah ke Kalender (.ics)</a><a class="button button--secondary" target="_blank" rel="noopener noreferrer" href="https://calendar.google.com/calendar/render?action=TEMPLATE&text={{ rawurlencode($item->title) }}&dates={{ $calStart }}/{{ $calEnd }}&details={{ rawurlencode(strip_tags($item->description)) }}&location={{ rawurlencode($item->location_name ?? '') }}">Google Calendar</a></div>
                </section>
                <section class="article-body"><h2>Tentang kegiatan</h2>@if(filled($item->description)){!! $richText->sanitize($item->description) !!}@else<p>Deskripsi kegiatan belum tersedia.</p>@endif</section>
                @include('public.partials.share', ['title' => $title, 'canonical' => $canonical])
            </div></div>
        @elseif ($kind === 'service')
            <div class="detail-columns"><div class="detail-main">
                @if($item->short_description)<p class="lead">{{ $item->short_description }}</p>@endif
                @if(filled($item->description))<section class="article-body">{!! $richText->sanitize($item->description) !!}</section>@endif
                <section class="info-panel"><h2>Persyaratan</h2>@if($item->requirements->isNotEmpty())<ul class="checklist">@foreach($item->requirements as $requirement)<li><span aria-hidden="true">□</span><span>{{ $requirement->requirement }} @if(!$requirement->is_required)<small>(opsional)</small>@endif</span></li>@endforeach</ul>@else<p>Informasi persyaratan belum tersedia.</p>@endif<button class="button button--secondary no-print" type="button" data-print>Cetak daftar syarat</button></section>
                <section class="info-panel"><h2>Langkah pelayanan</h2>@if($item->steps->isNotEmpty())<ol class="steps-list">@foreach($item->steps as $step)<li><span>{{ $step->step_number }}</span><div><strong>{{ $step->title }}</strong>@if($step->description)<p>{{ $step->description }}</p>@endif</div></li>@endforeach</ol>@else<p>Informasi prosedur belum tersedia.</p>@endif</section>
                @if($item->formMedia)<a class="button button--secondary" href="{{ $item->formMedia->url() }}" target="_blank" rel="noopener noreferrer">Unduh formulir atau template</a>@endif
                <p class="service-disclaimer">Layanan diproses langsung di Kantor Desa. Website ini hanya memberikan informasi.</p>
            </div><aside class="article-aside"><section class="info-panel"><h2>Ringkasan</h2><dl class="definition-list">@if($item->estimated_time)<div><dt>Perkiraan waktu</dt><dd>{{ $item->estimated_time }}</dd></div>@endif @if($item->cost_info)<div><dt>Biaya</dt><dd>{{ $item->cost_info }}</dd></div>@endif<div><dt>Jam pelayanan</dt><dd>{{ $hoursStatus['today']['open'] ?? '—' }}–{{ $hoursStatus['today']['close'] ?? '—' }} · {{ $hoursStatus['label'] }}</dd></div></dl>
                    @php($serviceWa = \App\PublicSiteData::whatsappNumber((string) ($settings['whatsapp'] ?? '')))
                    @if($serviceWa)<a class="button button--primary button--full" href="https://wa.me/{{ $serviceWa }}?text={{ rawurlencode($whatsappMessage) }}" target="_blank" rel="noopener noreferrer">Tanya via WhatsApp</a>@endif
                    @if(filled($settings['phone'] ?? null))<a class="button button--secondary button--full" href="tel:{{ preg_replace('/[^+0-9]/', '', $settings['phone']) }}"><x-icon name="phone" size="18" /> Telepon kantor desa</a>@endif<a class="text-link" href="{{ route('contact') }}">Kontak dan lokasi kantor <x-icon name="arrow-right" size="18" /></a></section></aside></div>
        @elseif ($kind === 'potential')
            <div class="detail-columns"><div class="detail-main">
                @if($item->coverMedia || $item->images->isNotEmpty())<div class="potential-gallery" data-lightbox-gallery>@if($item->coverMedia)<button type="button" data-lightbox-open data-lightbox-src="{{ $item->coverMedia->url('medium') }}" data-lightbox-caption="{{ $item->coverMedia->alt_text ?: $item->name }}"><img src="{{ $item->coverMedia->url('medium') }}" alt="{{ $item->coverMedia->alt_text ?: $item->name }}" width="{{ $item->coverMedia->width ?: 1000 }}" height="{{ $item->coverMedia->height ?: 660 }}" fetchpriority="high"></button>@endif @foreach($item->images as $image)@if($image->media)<button type="button" data-lightbox-open data-lightbox-src="{{ $image->media->url('medium') }}" data-lightbox-caption="{{ $image->caption ?: ($image->media->alt_text ?: $item->name) }}"><img src="{{ $image->media->url('thumbnail') }}" alt="{{ $image->caption ?: ($image->media->alt_text ?: $item->name) }}" width="{{ $image->media->width ?: 420 }}" height="{{ $image->media->height ?: 300 }}" loading="lazy"></button>@endif @endforeach</div>@endif
                @if(filled($item->description))<section class="article-body">{!! $richText->sanitize($item->description) !!}</section>@else@include('public.partials.empty', ['title' => 'Deskripsi potensi belum tersedia'])@endif
                @if($item->lat && $item->lng)<section class="info-panel"><h2>Lokasi</h2>@if($item->address)<p>{{ $item->address }}</p>@endif<div class="map-frame"><iframe src="https://www.google.com/maps?q={{ $item->lat }},{{ $item->lng }}&output=embed" title="Peta lokasi {{ $item->name }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div><a class="button button--secondary" href="https://www.google.com/maps/dir/?api=1&destination={{ $item->lat }},{{ $item->lng }}" target="_blank" rel="noopener noreferrer">Petunjuk arah</a></section>@endif
            </div><aside class="article-aside"><section class="info-panel"><h2>Informasi</h2><dl class="definition-list">@if($item->category)<div><dt>Kategori</dt><dd>{{ $item->category->name }}</dd></div>@endif @if($item->type->value !== 'tourism' && ($item->price_note || $item->price_min))<div><dt>Harga</dt><dd>{{ $item->price_note ?: 'Rp '.number_format((float) $item->price_min, 0, ',', '.').($item->price_max ? ' – Rp '.number_format((float) $item->price_max, 0, ',', '.') : '') }}</dd></div>@endif @if($item->ticket_info)<div><dt>Tiket</dt><dd>{{ $item->ticket_info }}</dd></div>@endif @if($item->opening_hours)<div><dt>Jam buka</dt><dd>{{ is_array($item->opening_hours) ? collect($item->opening_hours)->map(fn($hours, $day) => $day.': '.(is_array($hours) ? implode('–', $hours) : $hours))->implode('; ') : $item->opening_hours }}</dd></div>@endif @if($item->owner_name)<div><dt>Pengelola</dt><dd>{{ $item->owner_name }}</dd></div>@endif @if($item->address)<div><dt>Alamat</dt><dd>{{ $item->address }}</dd></div>@endif</dl>
                    @php($potentialWhatsapp = \App\PublicSiteData::whatsappNumber((string) $item->whatsapp))
                    @if($potentialWhatsapp !== '')<a class="button button--primary button--full" href="https://wa.me/{{ $potentialWhatsapp }}?text={{ rawurlencode('Halo, saya ingin bertanya tentang '.$item->name.'.') }}" target="_blank" rel="noopener noreferrer">Hubungi via WhatsApp</a>@endif
                    @if($item->phone)<a class="button button--secondary button--full" href="tel:{{ preg_replace('/[^+0-9]/', '', $item->phone) }}">Telepon pengelola</a>@endif
                    @if($item->instagram_url && str_starts_with($item->instagram_url, 'https://'))<a class="text-link" href="{{ $item->instagram_url }}" target="_blank" rel="noopener noreferrer">Instagram <x-icon name="arrow-up-right" size="18" /></a>@endif
                    @if($item->website_url && str_starts_with($item->website_url, 'https://'))<a class="text-link" href="{{ $item->website_url }}" target="_blank" rel="noopener noreferrer">Situs web <x-icon name="arrow-up-right" size="18" /></a>@endif
                </section></aside></div>
        @endif
        @if (in_array($kind, ['service', 'potential'], true))@include('public.partials.share', ['title' => $title, 'canonical' => $canonical])@endif
    </article>

    @if ($related->isNotEmpty())
        <section class="section-block related-content" aria-labelledby="related-title"><div class="section-heading"><div><p class="eyebrow">Lanjutkan membaca</p><h2 id="related-title">Informasi terkait</h2></div></div><div class="content-grid content-grid--three">@foreach($related as $relatedItem)@include('public.partials.card', ['item' => $relatedItem, 'kind' => match($kind) {'post' => 'news', 'announcement' => 'announcement', 'event' => 'event', 'service' => 'service', 'potential' => 'potential', default => 'news'}])@endforeach</div></section>
    @endif
@endsection
