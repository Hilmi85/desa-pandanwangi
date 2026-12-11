    <a class="skip-link" href="#konten-utama">Lewati ke konten</a>
    <header class="site-header" id="site-header">
        <div class="site-header__inner container-shell">
            <a class="brand" href="{{ route('home') }}" aria-label="Beranda {{ $settings['village_name'] ?? 'Desa Pandanwangi' }}">
                @if (!empty($settings['logo_media_id']) && isset($media[(int) $settings['logo_media_id']]))
                    <img class="brand__logo" src="{{ $media[(int) $settings['logo_media_id']]->url('thumbnail') }}" alt="Lambang Kabupaten Jombang" width="48" height="48">
                @else
                    <img class="brand__logo" src="{{ asset('images/lambang-kabupaten-jombang.png') }}" alt="Lambang Kabupaten Jombang" width="48" height="48">
                @endif
                <span><strong>{{ $settings['village_name'] ?? 'Desa Pandanwangi' }}</strong><small>{{ $settings['tagline'] ?? 'Informasi resmi desa' }}</small></span>
            </a>

            @include('layouts.navbar')
    </header>

    <dialog class="search-dialog" data-search-dialog aria-label="Pencarian informasi">
        <form class="search-form" method="get" action="{{ route('search') }}" role="search" data-autocomplete data-suggestion-url="{{ route('search.suggestions') }}">
            <div class="search-dialog__top"><label for="site-search">Apa yang ingin Anda cari?</label><button class="icon-button" type="button" data-close-search aria-label="Tutup pencarian"><x-icon name="close" /></button></div>
            <div class="search-form__row"><input id="site-search" name="q" type="search" minlength="3" autocomplete="off" data-search-input placeholder="Cari berita, agenda, dokumen…"><button class="button button--primary" type="submit">Cari</button></div>
            <ul class="suggestions" data-suggestions hidden></ul>
        </form>
    </dialog>
