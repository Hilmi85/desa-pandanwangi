<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php($customPrimaryPalette = app(\App\PrimaryColorPalette::class)->forHex($settings['primary_color'] ?? null))
    @php($whatsappDigits = \App\PublicSiteData::whatsappNumber((string) ($settings['whatsapp'] ?? '')))
    @php($whatsappMessage = $whatsappMessage ?? ($settings['whatsapp_default_message'] ?? 'Halo, saya ingin bertanya tentang informasi desa.'))
    <meta name="theme-color" content="{{ $customPrimaryPalette['--primary-600'] ?? '#1F7A45' }}">
    <title>{{ $__env->yieldContent('title', $metaTitle ?? (($title ?? 'Informasi Desa').' | '.($settings['village_name'] ?? 'Desa Pandanwangi'))) }}</title>
    <meta name="description" content="{{ $__env->yieldContent('meta_description', $metaDescription ?? ($settings['seo_description'] ?? 'Informasi resmi Desa Pandanwangi.')) }}">
    <link rel="canonical" href="{{ $canonical ?? url()->current() }}">
    <meta property="og:type" content="{{ isset($item) ? 'article' : 'website' }}">
    <meta property="og:title" content="{{ $metaTitle ?? ($title ?? 'Desa Pandanwangi') }}">
    <meta property="og:description" content="{{ $metaDescription ?? ($settings['seo_description'] ?? 'Informasi resmi Desa Pandanwangi.') }}">
    <meta property="og:url" content="{{ $canonical ?? url()->current() }}">
    @php($ogMedia = $settings['og_image_media_id'] ?? null)
    @if ($ogMedia && isset($media[(int) $ogMedia]))
        <meta property="og:image" content="{{ $media[(int) $ogMedia]->url('medium') }}"><meta name="twitter:image" content="{{ $media[(int) $ogMedia]->url('medium') }}">
    @elseif (isset($item) && ($item->thumbnail ?? $item->coverMedia ?? null))
        <meta property="og:image" content="{{ ($item->thumbnail ?? $item->coverMedia)->url('medium') }}"><meta name="twitter:image" content="{{ ($item->thumbnail ?? $item->coverMedia)->url('medium') }}">
    @endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $metaTitle ?? ($title ?? 'Desa Pandanwangi') }}">
    <meta name="twitter:description" content="{{ $metaDescription ?? ($settings['seo_description'] ?? 'Informasi resmi Desa Pandanwangi.') }}">
    @if (!empty($settings['favicon_media_id']) && isset($media[(int) $settings['favicon_media_id']]))
        <link rel="icon" href="{{ $media[(int) $settings['favicon_media_id']]->url() }}">
    @endif
    <link rel="preload" href="{{ asset('fonts/plus-jakarta-sans-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if ($customPrimaryPalette)
        <style nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}" id="custom-primary-palette">:root { @foreach ($customPrimaryPalette as $token => $value) {{ $token }}: {{ $value }}; @endforeach }</style>
    @endif
    @stack('head')
    @foreach (($jsonLd ?? []) as $structuredData)
        <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}" type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
    @endforeach
    @if (!empty($breadcrumbs))
        <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}" type="application/ld+json">{!! json_encode(['@@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => collect(array_merge([['label' => 'Beranda', 'url' => route('home')]], $breadcrumbs))->values()->map(fn ($crumb, $index) => ['@type' => 'ListItem', 'position' => $index + 1, 'name' => $crumb['label'], 'item' => $crumb['url'] ?? url()->current()])->all()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
    @endif
</head>
<body class="min-h-screen bg-[var(--color-canvas)] text-[var(--color-ink)] antialiased @if (request()->routeIs('home')) page-home @endif">
    <a class="skip-link" href="#konten-utama">Lewati ke konten</a>
    <header class="site-header" id="site-header">
        <div class="site-header__inner container-shell">
            <a class="brand" href="{{ route('home') }}" aria-label="Beranda {{ $settings['village_name'] ?? 'Desa Pandanwangi' }}">
                @if (!empty($settings['logo_media_id']) && isset($media[(int) $settings['logo_media_id']]))
                    <img class="brand__logo" src="{{ $media[(int) $settings['logo_media_id']]->url('thumbnail') }}" alt="Logo {{ $settings['village_name'] ?? 'desa' }}" width="48" height="48">
                @else
                    <span class="brand__mark" aria-hidden="true">{{ mb_substr($settings['village_name'] ?? 'DP', 0, 1) }}</span>
                @endif
                <span><strong>{{ $settings['village_name'] ?? 'Desa Pandanwangi' }}</strong><small>{{ $settings['tagline'] ?? 'Informasi resmi desa' }}</small></span>
            </a>

            <nav class="desktop-nav" aria-label="Navigasi utama">
                @include('public.partials.menu-items', ['items' => $header_menu ?? collect(), 'depth' => 0])
            </nav>

            <div class="header-actions">
                <a class="header-login" href="{{ route('admin.login') }}">Masuk <x-icon name="arrow-up-right" size="14" /></a>
                <button class="icon-button" type="button" data-open-search aria-label="Buka pencarian"><x-icon name="search" size="22" /></button>
                <button class="icon-button mobile-menu-button" type="button" data-open-menu aria-expanded="false" aria-controls="mobile-navigation" aria-label="Buka menu"><x-icon name="menu" size="22" /></button>
            </div>
        </div>
        <div class="mobile-navigation" id="mobile-navigation" role="dialog" aria-modal="true" aria-label="Menu utama" hidden>
            <div class="mobile-navigation__top">
                <span class="eyebrow">Menu utama</span>
                <button class="icon-button" type="button" data-close-menu aria-label="Tutup menu"><x-icon name="close" /></button>
            </div>
            <nav aria-label="Navigasi mobile">
                @include('public.partials.menu-items', ['items' => $header_menu ?? collect(), 'depth' => 0])
            </nav>
            <form class="search-form" method="get" action="{{ route('search') }}" role="search">
                <label for="mobile-search">Cari informasi desa</label>
                <div class="search-form__row"><input id="mobile-search" name="q" type="search" minlength="3" placeholder="Berita, agenda, layanan…"><button class="button button--primary" type="submit">Cari</button></div>
            </form>
            <a class="button button--primary mobile-navigation__login" href="{{ route('admin.login') }}">Masuk ke panel admin <x-icon name="arrow-up-right" size="16" /></a>
        </div>
    </header>

    <dialog class="search-dialog" data-search-dialog aria-label="Pencarian informasi">
        <form class="search-form" method="get" action="{{ route('search') }}" role="search" data-autocomplete data-suggestion-url="{{ route('search.suggestions') }}">
            <div class="search-dialog__top"><label for="site-search">Apa yang ingin Anda cari?</label><button class="icon-button" type="button" data-close-search aria-label="Tutup pencarian"><x-icon name="close" /></button></div>
            <div class="search-form__row"><input id="site-search" name="q" type="search" minlength="3" autocomplete="off" data-search-input placeholder="Cari berita, agenda, dokumen…"><button class="button button--primary" type="submit">Cari</button></div>
            <ul class="suggestions" data-suggestions hidden></ul>
        </form>
    </dialog>

    <main id="konten-utama" class="container-shell main-content">
        @if (!empty($breadcrumbs))
            @include('public.partials.breadcrumbs', ['breadcrumbs' => $breadcrumbs])
        @endif
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container-shell footer-grid">
            <section>
                <a class="footer-brand" href="{{ route('home') }}">
                    @if (!empty($settings['logo_media_id']) && isset($media[(int) $settings['logo_media_id']]))
                        <img class="footer-brand__logo" src="{{ $media[(int) $settings['logo_media_id']]->url('thumbnail') }}" alt="Logo {{ $settings['village_name'] ?? 'desa' }}" width="40" height="40" loading="lazy">
                    @else
                        <span class="footer-brand__mark" aria-hidden="true">{{ mb_substr($settings['village_name'] ?? 'DP', 0, 1) }}</span>
                    @endif
                    <span><strong>{{ $settings['village_name'] ?? 'Desa Pandanwangi' }}</strong><small>{{ $settings['tagline'] ?? 'Situs resmi pemerintah desa' }}</small></span>
                </a>
                @if (filled($settings['address'] ?? null)) <p>{{ $settings['address'] }}</p> @endif
                @if (filled($settings['phone'] ?? null)) <p><a href="tel:{{ preg_replace('/[^+0-9]/', '', $settings['phone']) }}">{{ $settings['phone'] }}</a></p> @endif
                @if (filled($settings['email'] ?? null)) <p><a href="mailto:{{ $settings['email'] }}">{{ $settings['email'] }}</a></p> @endif
                <p class="muted">{{ $settings['footer_text'] ?? '' }}</p>
            </section>
            @if(($footer_menu ?? collect())->isNotEmpty())<section><h2>Jelajahi</h2><ul class="footer-links">
                @foreach (($footer_menu ?? collect()) as $menuItem)
                    <li><a href="{{ $menuItem->publicUrl() }}" target="{{ $menuItem->target }}" @if($menuItem->target === '_blank') rel="noopener noreferrer" @endif>{{ $menuItem->label }}</a></li>
                @endforeach
            </ul></section>@endif
            @if(($quick_links ?? collect())->isNotEmpty())<section><h2>Link cepat</h2><ul class="footer-links">
                @foreach (($quick_links ?? collect()) as $quickLink)<li><a href="{{ \App\SafePublicUrl::normalize($quickLink->url) }}" @if(str_starts_with($quickLink->url, 'https://') || str_starts_with($quickLink->url, 'http://')) target="_blank" rel="noopener noreferrer" @endif>{{ $quickLink->label }}</a></li>@endforeach
            </ul></section>@endif
            <section>
            @php($footerSocial = ['facebook_url' => ['Facebook', 'share'], 'instagram_url' => ['Instagram', 'share'], 'youtube_url' => ['YouTube', 'share'], 'tiktok_url' => ['TikTok', 'share']])
            @php($hasFooterSocial = collect($footerSocial)->keys()->contains(fn($key) => filled($settings[$key] ?? null) && str_starts_with($settings[$key], 'https://')))
            @if($hasFooterSocial)<h2>Ikuti kami</h2><ul class="social-links">@foreach($footerSocial as $key => [$label, $icon])@if(filled($settings[$key] ?? null) && str_starts_with($settings[$key], 'https://'))<li><a href="{{ $settings[$key] }}" target="_blank" rel="noopener noreferrer"><span class="social-icon"><x-icon :name="$icon" size="18" /></span>{{ $label }} <x-icon name="arrow-up-right" size="16" /></a></li>@endif @endforeach</ul>@endif
            <h2>Jam pelayanan</h2>
            @php($footerHours = is_array($settings['service_hours'] ?? null) ? $settings['service_hours'] : [])
            @php($footerDays = ['monday' => 'Senin', 'tuesday' => 'Selasa', 'wednesday' => 'Rabu', 'thursday' => 'Kamis', 'friday' => 'Jumat', 'saturday' => 'Sabtu', 'sunday' => 'Minggu'])
            @if (count($footerHours))<ul class="footer-hours">@foreach($footerDays as $dayKey => $dayLabel)@php($dayHours = $footerHours[$dayKey] ?? $footerHours[mb_strtolower($dayLabel)] ?? null)@if($dayHours)<li><span>{{ $dayLabel }}</span><span>@if(!is_array($dayHours)){{ $dayHours }}@elseif($dayHours['closed'] ?? false)Tutup@else{{ $dayHours['open'] ?? $dayHours['start'] ?? '—' }}–{{ $dayHours['close'] ?? $dayHours['end'] ?? '—' }}@endif</span></li>@endif @endforeach</ul>@else<p>Jam pelayanan belum diinformasikan.</p>@endif
            </section>
        </div>
        <div class="container-shell footer-bottom">
            <span>© {{ now()->year }} {{ $settings['village_name'] ?? 'Desa Pandanwangi' }}</span>
            <div class="font-size-controls" role="group" aria-label="Pengaturan ukuran teks">
                <span>Ukuran teks</span>
                <button type="button" data-font-size="decrease" aria-label="Kecilkan teks">A−</button>
                <button type="button" data-font-size="reset" aria-label="Kembalikan ukuran teks normal">A</button>
                <button type="button" data-font-size="increase" aria-label="Besarkan teks">A+</button>
            </div>
            <a href="{{ route('privacy') }}">Kebijakan Privasi</a>
        </div>
    </footer>

    @if (($settings['whatsapp_float_enabled'] ?? true) && $whatsappDigits !== '')
        <a class="whatsapp-float" href="https://wa.me/{{ $whatsappDigits }}?text={{ rawurlencode($whatsappMessage) }}" target="_blank" rel="noopener noreferrer" aria-label="Hubungi Desa melalui WhatsApp"><x-icon name="message-circle" size="24" /><span class="whatsapp-float__label">Hubungi Kami</span></a>
    @endif
    <dialog class="lightbox" data-lightbox aria-label="Tampilan gambar"><button type="button" class="lightbox__close icon-button" data-lightbox-close aria-label="Tutup gambar"><x-icon name="close" /></button><button type="button" class="lightbox__prev icon-button" data-lightbox-prev aria-label="Gambar sebelumnya"><x-icon name="arrow-left" /></button><figure><img data-lightbox-image alt=""><figcaption data-lightbox-caption></figcaption></figure><button type="button" class="lightbox__next icon-button" data-lightbox-next aria-label="Gambar berikutnya"><x-icon name="arrow-right" /></button><span class="lightbox__count" data-lightbox-count></span></dialog>
    <button class="back-to-top" type="button" data-back-to-top aria-label="Kembali ke atas"><x-icon name="arrow-up" /></button>
    <div class="toast" role="status" aria-live="polite" data-toast></div>
</body>
</html>
