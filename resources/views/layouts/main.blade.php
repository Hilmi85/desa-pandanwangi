<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php($customPrimaryPalette = app(\App\PrimaryColorPalette::class)->forHex($settings['primary_color'] ?? null))
    @php($isTransparencyPage = request()->routeIs('transparency.*', 'budget.*', 'documents.*', 'statistics'))
    @php($isBudgetPage = request()->routeIs('budget.*'))
    @php($isInformationPage = request()->routeIs('news.*', 'announcements.*', 'agenda.*', 'gallery.*', 'services.*', 'potentials.*', 'contact') || $isTransparencyPage)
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
    @vite(['resources/css/app.css'])
    @if (request()->routeIs('profile.*'))
        @vite(['resources/css/profile.css'])
    @endif
    @if ($isInformationPage)
        @vite(['resources/css/information.css'])
    @endif
    @if (request()->routeIs('home'))
        @vite(['resources/css/home.css'])
    @endif
    @vite(['resources/js/app.js'])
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
<body class="min-h-screen bg-[var(--color-canvas)] text-[var(--color-ink)] antialiased @if (request()->routeIs('home')) page-home @endif @if (request()->routeIs('profile.*')) page-profile @endif @if ($isInformationPage) page-information @endif @if ($isTransparencyPage) page-transparency @endif @if ($isBudgetPage) page-budget @endif">
    @include('layouts.header')

    <main id="konten-utama" class="container-shell main-content">
        @if (!empty($breadcrumbs))
            @include('public.partials.breadcrumbs', ['breadcrumbs' => $breadcrumbs])
        @endif
        @yield('content')
    </main>

    @include('layouts.footer')
</body>
</html>
