@extends('layouts.main')

@section('content')
    @php
        $marqueeItems = collect();
        if ($featuredNews) {
            $marqueeItems->push(['label' => 'Berita', 'text' => $featuredNews->title, 'url' => route('news.show', ['slug' => $featuredNews->slug])]);
        }
        foreach ($upcomingEvents as $event) {
            $marqueeItems->push(['label' => $event->start_at?->translatedFormat('d M') ?? 'Agenda', 'text' => $event->title, 'url' => route('agenda.show', ['slug' => $event->slug])]);
        }
        if ($marqueeItems->isEmpty()) {
            $marqueeItems->push(['label' => 'Selamat datang', 'text' => 'Website resmi '.(($settings['village_name'] ?? null) ?: 'Desa Pandanwangi'), 'url' => route('home')]);
        }
        $marqueeItems = $marqueeItems
            ->merge([
                ['label' => 'Layanan', 'text' => 'Persyaratan dan alur layanan desa', 'url' => route('services.index')],
                ['label' => 'Agenda', 'text' => 'Jadwal kegiatan dan acara desa', 'url' => route('agenda.index')],
                ['label' => 'Potensi', 'text' => 'Produk dan potensi unggulan desa', 'url' => route('potentials.index')],
                ['label' => 'Transparansi', 'text' => 'APBDes dan informasi anggaran desa', 'url' => route('transparency.index')],
            ])
            ->unique('url')
            ->take(10)
            ->values();

        $heroPhotos = [
            ['src' => asset('images/banners/pertanian-jombang.webp'), 'alt' => 'Petani menanam padi di sawah Kabupaten Jombang', 'width' => 1200, 'height' => 675],
            ['src' => asset('images/banners/masjid-agung-jombang.webp'), 'alt' => 'Masjid Agung Baitul Mukminin Jombang', 'width' => 1200, 'height' => 675],
            ['src' => asset('images/banners/kebun-durian-wonosalam.webp'), 'alt' => 'Petani merawat tanaman durian di Wonosalam, Jombang', 'width' => 1200, 'height' => 675],
            ['src' => asset('images/banners/sungai-brantas-megaluh.webp'), 'alt' => 'Perahu melintasi Sungai Brantas di Megaluh saat senja', 'width' => 1200, 'height' => 675],
            ['src' => asset('images/banners/kebun-jeruk-jombang.webp'), 'alt' => 'Petani memetik jeruk di kebun Desa Ngampungan, Jombang', 'width' => 1200, 'height' => 675],
        ];

        $heroBanners = $banners->values();
        $heroSlides = collect($heroPhotos)->map(fn (array $photo, int $index): array => [
            'photo' => $photo,
            'banner' => $heroBanners->isNotEmpty() ? $heroBanners->get($index % $heroBanners->count()) : null,
        ]);

        $quickLinks = $quick_links ?? collect();
        if ($quickLinks->isEmpty()) {
            $quickLinks = collect([
                (object) ['label' => 'Berita desa', 'url' => route('news.index'), 'icon' => 'book-open'],
                (object) ['label' => 'Layanan administrasi', 'url' => route('services.index'), 'icon' => 'building'],
                (object) ['label' => 'Agenda kegiatan', 'url' => route('agenda.index'), 'icon' => 'calendar'],
                (object) ['label' => 'Transparansi', 'url' => route('transparency.index'), 'icon' => 'chart'],
            ]);
        }
    @endphp

    <section class="hero" aria-labelledby="hero-title" @if($heroSlides->isNotEmpty()) data-rotator @endif>
        @if ($heroSlides->isNotEmpty())
            <div class="hero__slides" aria-live="polite">
                @foreach ($heroSlides as $index => $slide)
                    @php($heroPhoto = $slide['photo'])
                    @php($banner = $slide['banner'])
                    <article class="hero-slide {{ $index === 0 ? 'is-active' : '' }}" data-slide @if($index !== 0) hidden @endif>
                        <img class="hero-slide__image" src="{{ $heroPhoto['src'] }}" alt="{{ $heroPhoto['alt'] }}" width="{{ $heroPhoto['width'] }}" height="{{ $heroPhoto['height'] }}" fetchpriority="{{ $index === 0 ? 'high' : 'auto' }}" @if($index > 0) loading="lazy" @endif>
                        <div class="hero-slide__shade"></div>
                        <div class="hero-slide__content">
                            <p class="hero-badge"><i aria-hidden="true"></i> Pemerintah {{ $settings['village_name'] ?? 'Desa Pandanwangi' }}</p>
                            @php($heroTitle = $banner?->title ?: ($settings['welcome_title'] ?? 'Selamat Datang di Desa Pandanwangi'))
                            @if ($index === 0)
                                <h1 id="hero-title">{{ $heroTitle }}</h1>
                            @else
                                <h2 class="hero-slide__title">{{ $heroTitle }}</h2>
                            @endif
                            @if ($banner?->subtitle)<p>{{ $banner->subtitle }}</p>@elseif(filled($settings['tagline'] ?? null))<p>{{ $settings['tagline'] }}</p>@endif
                            @if ($banner?->link_url)<a class="button button--light" href="{{ \App\SafePublicUrl::normalize($banner->link_url) }}" @if(str_starts_with($banner->link_url, 'https://') || str_starts_with($banner->link_url, 'http://')) target="_blank" rel="noopener noreferrer" @endif>{{ $banner->button_text ?: 'Jelajahi' }}</a>@endif
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="hero__fallback">
                <div class="hero__photo-collage" aria-hidden="true">
                    @foreach (array_slice($heroPhotos, 0, 2) as $heroPhoto)
                        <img src="{{ $heroPhoto['src'] }}" alt="" width="{{ $heroPhoto['width'] }}" height="{{ $heroPhoto['height'] }}" @if($loop->first) fetchpriority="high" @else loading="lazy" @endif>
                    @endforeach
                </div>
                <p class="hero-badge"><i aria-hidden="true"></i> Website resmi pemerintah desa</p>
                <h1 id="hero-title">{{ $welcomeTitle }}</h1>
                <p>{{ $settings['tagline'] ?? 'Informasi, kegiatan, dan potensi Desa Pandanwangi.' }}</p>
                <div class="hero__actions"><a class="button button--light" href="{{ route('profile.index') }}">Mengenal Desa <x-icon name="arrow-right" size="18" /></a><a class="button button--outline-light" href="{{ route('news.index') }}">Baca Berita</a></div>
                <nav class="hero__quicklinks" aria-label="Tautan populer">
                    <a href="{{ route('services.index') }}"><x-icon name="building" size="18" /><span>Layanan publik</span></a>
                    <a href="{{ route('agenda.index') }}"><x-icon name="calendar" size="18" /><span>Agenda desa</span></a>
                    <a href="{{ route('transparency.index') }}"><x-icon name="chart" size="18" /><span>Transparansi</span></a>
                </nav>
                {{-- <a class="hero__scroll" href="#info-desa"><span>Jelajahi desa</span><x-icon name="chevron-down" size="18" /></a> --}}
            </div>
        @endif
    </section>

    <section class="info-marquee" id="info-desa" aria-label="Informasi terkini desa">
        <div class="container-shell info-marquee__inner">
            <span class="info-marquee__badge"><span class="info-marquee__dot" aria-hidden="true"></span> Info Desa</span>
            <div class="info-marquee__viewport">
                <div class="info-marquee__track">
                    @foreach ([0, 1] as $groupIndex)
                        <div class="info-marquee__group" @if ($groupIndex === 1) inert @endif>
                            @foreach ($marqueeItems as $marqueeItem)
                                <a href="{{ $marqueeItem['url'] }}"><span class="info-marquee__bullet" aria-hidden="true">•</span><strong>{{ $marqueeItem['label'] }}</strong><span>{{ $marqueeItem['text'] }}</span></a>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- @if ($pinnedAnnouncements->isNotEmpty())
        <section class="announcement-strip" aria-label="Pengumuman penting">
            <strong><x-icon name="megaphone" size="18" /> Penting</strong><div class="announcement-strip__items">
                @foreach ($pinnedAnnouncements as $announcement)<a href="{{ route('announcements.show', ['slug' => $announcement->slug]) }}">{{ $announcement->title }}</a>@endforeach
            </div>
        </section>
    @endif --}}

    {{-- @if ($quickLinks->isNotEmpty())
        <section class="section-block quick-links" aria-labelledby="quick-links-title">
            <div class="section-heading section-heading--compact"><div><p class="eyebrow" style="margin-top:20px;">Akses cepat</p><h2 id="quick-links-title">Informasi yang sering dicari</h2></div></div>
            <div class="quick-links__grid">
                @foreach ($quickLinks as $quickLink)<a class="quick-link" href="{{ \App\SafePublicUrl::normalize($quickLink->url) }}" @if(str_starts_with($quickLink->url, 'https://') || str_starts_with($quickLink->url, 'http://')) target="_blank" rel="noopener noreferrer" @endif><span><x-icon :name="$quickLink->icon ?: 'arrow-up-right'" size="22" /></span><strong>{{ $quickLink->label }}</strong><x-icon name="arrow-right" size="18" /></a>@endforeach
            </div>
        </section>
    @endif --}}

    @if (filled($welcomeText) || filled($headName) || $headPhoto)
        <section class="section-block welcome-block" aria-labelledby="welcome-title">
            @if ($headPhoto)<img class="welcome-block__photo" src="{{ $headPhoto->url('medium') }}" alt="{{ $headPhoto->alt_text ?: ($headName ?: 'Kepala Desa') }}" width="{{ $headPhoto->width ?: 480 }}" height="{{ $headPhoto->height ?: 560 }}" loading="lazy">@endif
            <div><p class="eyebrow">Sambutan kepala desa</p><h2 id="welcome-title">{{ $welcomeTitle }}</h2>
                @if ($welcomeText)<p>{{ \Illuminate\Support\Str::limit(strip_tags($welcomeText), 400) }}</p>@endif
                @if ($headName)<p class="welcome-block__name">{{ $headName }}<span>Kepala Desa</span></p>@endif
                <a class="text-link" href="{{ route('profile.section', ['section' => 'pemerintahan']) }}">Kenali Pemerintahan Desa <x-icon name="arrow-right" size="18" /></a>
            </div>
        </section>
    @endif

    @if ($highlights->isNotEmpty())
        <section class="section-block stats-band" aria-labelledby="highlights-title">
            <div class="section-heading section-heading--compact"><div><p class="eyebrow">Sekilas Pandanwangi</p><h2 id="highlights-title">Desa dalam angka</h2></div><a class="text-link" href="{{ route('statistics') }}">Lihat statistik <x-icon name="arrow-right" size="18" /></a></div>
            <div class="stats-grid">
                @foreach ($highlights as $stat)
                    @php($number = str_replace(',', '.', str_replace('.', '', preg_replace('/[^0-9.,]/', '', $stat->value))))
                    @php($statLabel = trim((string) preg_replace('/^\[CONTOH\]\s*/iu', '', (string) $stat->label)))
                    <article class="stat-card"><span><x-icon :name="$stat->icon ?: 'sparkles'" size="22" /></span><strong data-count-up="{{ is_numeric($number) ? $number : '' }}">{{ $stat->value }}</strong><p>{{ $statLabel }} @if($stat->unit && mb_strtolower($stat->unit) !== mb_strtolower($statLabel))<small>{{ $stat->unit }}</small>@endif</p></article>
                @endforeach
            </div>
        </section>
    @endif

    @if ($featuredNews || $otherNews->isNotEmpty())
        @php($homeNewsItems = collect([$featuredNews])->filter()->merge($otherNews)->take(4)->values())
        <section class="section-block home-news" aria-labelledby="news-title">
            <div class="section-heading section-heading--compact"><div><p class="eyebrow">Kabar terbaru</p><h2 id="news-title">Berita Desa</h2><p>Informasi kegiatan dan perkembangan Desa Pandanwangi.</p></div><a class="button button--secondary" href="{{ route('news.index') }}">Semua berita <x-icon name="arrow-right" size="18" /></a></div>
            <div class="home-news__layout" data-news-carousel>
                <div class="home-news__carousel" aria-label="Berita terkini" aria-roledescription="carousel">
                    @foreach ($homeNewsItems as $index => $news)
                        @php($newsMedia = $news->thumbnail)
                        <a class="home-news__featured" href="{{ route('news.show', ['slug' => $news->slug]) }}" data-news-slide @if ($index !== 0) hidden @endif>
                            @if ($newsMedia)
                                <img class="home-news__featured-image" src="{{ $newsMedia->url('medium') }}" alt="{{ $newsMedia->alt_text ?: $news->title }}" width="{{ $newsMedia->width ?: 800 }}" height="{{ $newsMedia->height ?: 520 }}" @if ($index === 0) fetchpriority="high" @else loading="lazy" @endif decoding="async">
                            @else
                                <span class="home-news__featured-image home-news__featured-image--empty" aria-hidden="true"><x-icon name="book-open" size="48" /></span>
                            @endif
                            <span class="home-news__shade" aria-hidden="true"></span>
                            <span class="home-news__featured-body">
                                <span class="home-news__badge">{{ $news->category?->name ?? 'Berita Desa' }}</span>
                                <strong class="home-news__featured-title">{{ $news->title }}</strong>
                                @php($newsExcerpt = trim(strip_tags((string) ($news->excerpt ?: $news->content))))
                                @if ($newsExcerpt !== '')
                                    <span class="home-news__featured-summary">{{ \Illuminate\Support\Str::limit($newsExcerpt, 150) }}</span>
                                @endif
                                <span class="home-news__meta">
                                    @if ($news->published_at)
                                        <time datetime="{{ $news->published_at->toIso8601String() }}">{{ $news->published_at->locale('id')->translatedFormat('j F Y') }}</time>
                                        <span aria-hidden="true">•</span>
                                    @endif
                                    <span>{{ $news->author?->name ?? 'Pemerintah Desa Pandanwangi' }}</span>
                                </span>
                            </span>
                        </a>
                    @endforeach
                    @if ($homeNewsItems->count() > 1)
                        <button class="home-news__toggle" type="button" data-news-toggle aria-label="Jeda pergantian berita" title="Jeda pergantian berita">
                            <span data-news-toggle-icon="pause"><x-icon name="pause" size="18" /></span>
                            <span data-news-toggle-icon="play" hidden><x-icon name="play" size="18" /></span>
                        </button>
                    @endif
                </div>
                <div class="home-news__list {{ $homeNewsItems->count() < 4 ? 'home-news__list--compact' : '' }}">
                    @foreach ($homeNewsItems as $index => $news)
                        @php($newsMedia = $news->thumbnail)
                        <a class="home-news__item {{ $index === 0 ? 'is-active' : '' }}" href="{{ route('news.show', ['slug' => $news->slug]) }}" data-news-item @if ($index === 0) aria-current="true" @endif>
                            <span class="home-news__item-thumb">
                                @if ($newsMedia)
                                    <img src="{{ $newsMedia->url('medium') }}" alt="" width="{{ $newsMedia->width ?: 800 }}" height="{{ $newsMedia->height ?: 520 }}" loading="lazy" decoding="async">
                                @else
                                    <span class="home-news__item-thumb--empty" aria-hidden="true"><x-icon name="book-open" size="22" /></span>
                                @endif
                            </span>
                            <span class="home-news__item-body">
                                <strong class="home-news__item-title">{{ $news->title }}</strong>
                                @if ($news->published_at)
                                    <span class="home-news__date"><x-icon name="calendar" size="14" /> <time datetime="{{ $news->published_at->toIso8601String() }}">{{ $news->published_at->locale('id')->translatedFormat('j F Y') }}</time></span>
                                @endif
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($upcomingEvents->isNotEmpty())
        <section class="section-block section-tint" aria-labelledby="events-title">
            <div class="section-heading section-heading--compact"><div><p class="eyebrow">Catat tanggalnya</p><h2 id="events-title">Agenda terdekat</h2><p>Kegiatan yang akan datang dan sedang berlangsung.</p></div><a class="button button--secondary" href="{{ route('agenda.index') }}">Lihat kalender <x-icon name="arrow-right" size="18" /></a></div>
            <div class="content-grid content-grid--three">@foreach ($upcomingEvents as $event)@include('public.partials.card', ['item' => $event, 'kind' => 'event'])@endforeach</div>
        </section>
    @endif

    @if ($homeServices->isNotEmpty())
        <section class="section-block" aria-labelledby="services-title">
            <div class="section-heading section-heading--compact"><div><p class="eyebrow">Informasi untuk warga</p><h2 id="services-title">Informasi layanan</h2><p>Ketahui persyaratan dan alur layanan sebelum berkunjung ke kantor desa.</p></div><a class="button button--secondary" href="{{ route('services.index') }}">Semua layanan <x-icon name="arrow-right" size="18" /></a></div>
            <div class="content-grid content-grid--three">@foreach ($homeServices as $service)@include('public.partials.card', ['item' => $service, 'kind' => 'service'])@endforeach</div>
        </section>
    @endif

    @if ($featuredPotentials->isNotEmpty())
        <section class="section-block section-tint" aria-labelledby="potential-title">
            <div class="section-heading section-heading--compact"><div><p class="eyebrow">Karya dan alam lokal</p><h2 id="potential-title">Potensi Desa</h2><p>Produk, usaha, dan tempat menarik dari masyarakat desa.</p></div><a class="button button--secondary" href="{{ route('potentials.index') }}">Jelajahi potensi <x-icon name="arrow-right" size="18" /></a></div>
            <div class="content-grid content-grid--three">@foreach ($featuredPotentials as $potential)@include('public.partials.card', ['item' => $potential, 'kind' => 'potential'])@endforeach</div>
        </section>
    @endif

    @if ($latestGalleries->isNotEmpty())
        <section class="section-block" aria-labelledby="gallery-title">
            <div class="section-heading section-heading--compact"><div><p class="eyebrow">Cerita dalam gambar</p><h2 id="gallery-title">Galeri kegiatan</h2></div><a class="button button--secondary" href="{{ route('gallery.index') }}">Semua album <x-icon name="arrow-right" size="18" /></a></div>
            <div class="content-grid content-grid--three">@foreach ($latestGalleries as $gallery)@include('public.partials.card', ['item' => $gallery, 'kind' => 'gallery'])@endforeach</div>
        </section>
    @endif

    <section class="section-block contact-teaser" aria-labelledby="contact-title">
        <div><p class="eyebrow">Kami siap membantu</p><h2 id="contact-title">Kunjungi atau hubungi kantor desa</h2>
            @if (filled($settings['address'] ?? null))<p>{{ $settings['address'] }}</p>@else<p>Informasi alamat kantor desa akan ditampilkan setelah diperbarui.</p>@endif
            @if (filled($settings['phone'] ?? null))<a class="text-link" href="tel:{{ preg_replace('/[^+0-9]/', '', $settings['phone']) }}">{{ $settings['phone'] }}</a>@endif
            <p><a class="button button--primary" href="{{ route('contact') }}">Kontak dan lokasi <x-icon name="arrow-right" size="18" /></a></p>
        </div>
        @if ($mapEmbedUrl)<div class="map-frame"><iframe src="{{ $mapEmbedUrl }}" title="Peta lokasi kantor Desa Pandanwangi" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div>@endif
    </section>
@endsection
