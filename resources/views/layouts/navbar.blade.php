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
