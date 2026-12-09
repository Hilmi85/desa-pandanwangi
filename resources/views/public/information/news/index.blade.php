@extends('layouts.main')

@section('content')
    <header class="page-heading">
        <p class="eyebrow">{{ $module === 'layanan' ? 'Informasi publik' : 'Informasi Desa Pandanwangi' }}</p>
        <h1>{{ $definition['title'] }}</h1>
        <p>{{ $definition['description'] }}</p>
    </header>

    @if ($module === 'layanan' && $openingStatus)
        <div class="notice-banner"><x-icon class="status-icon {{ $openingStatus['isOpen'] ? 'status-icon--open' : 'status-icon--closed' }}" :name="$openingStatus['isOpen'] ? 'circle-check' : 'clock'" size="22" /><div><strong>{{ $openingStatus['label'] }}</strong><p>Jam pelayanan hari ini: {{ $openingStatus['today']['open'] ?? '—' }}–{{ $openingStatus['today']['close'] ?? '—' }}</p></div><a class="text-link" href="{{ route('contact') }}">Hubungi kantor <x-icon name="arrow-right" size="18" /></a></div>
    @endif

    @if ($module === 'agenda')
                <div class="view-switch" role="group" aria-label="Tampilan agenda"><button type="button" data-agenda-view="list" aria-pressed="false">Daftar</button><button type="button" data-agenda-view="calendar" aria-pressed="false">Kalender</button></div>
        <section class="agenda-calendar" data-agenda-calendar aria-labelledby="calendar-title">
            <div class="calendar-heading"><a class="icon-button" href="{{ route('agenda.index', request()->except(['bulan', 'tanggal', 'page']) + ['bulan' => $month->copy()->subMonth()->format('Y-m')]) }}" aria-label="Bulan sebelumnya"><x-icon name="arrow-left" /></a><h2 id="calendar-title">{{ $monthTitle }}</h2><a class="icon-button" href="{{ route('agenda.index', request()->except(['bulan', 'tanggal', 'page']) + ['bulan' => $month->copy()->addMonth()->format('Y-m')]) }}" aria-label="Bulan berikutnya"><x-icon name="arrow-right" /></a></div>
            <div class="calendar-grid calendar-grid--labels" aria-hidden="true">@foreach(['Sen','Sel','Rab','Kam','Jum','Sab','Min'] as $day)<span>{{ $day }}</span>@endforeach</div>
            <div class="calendar-grid">
                @foreach ($calendarDays as $calendarDay)
                    @php($date = $calendarDay['date'])
                    <a class="calendar-day {{ !$calendarDay['inMonth'] ? 'calendar-day--outside' : '' }} {{ $selectedDate === $date->toDateString() ? 'is-selected' : '' }}" href="{{ route('agenda.index', request()->except(['tanggal', 'page']) + ['bulan' => $month->format('Y-m'), 'tanggal' => $date->toDateString()]) }}" aria-label="{{ $date->locale('id')->translatedFormat('d F Y') }}{{ $calendarDay['events']->isNotEmpty() ? ', '.$calendarDay['events']->count().' agenda' : '' }}">
                        <span>{{ $date->day }}</span>@if($calendarDay['events']->isNotEmpty())<i aria-hidden="true"></i><small>{{ $calendarDay['events']->count() }} agenda</small>@endif
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <div class="listing-layout {{ $module === 'agenda' ? 'listing-layout--agenda' : '' }}">
        <section class="listing-main" aria-label="Daftar {{ strtolower($definition['title']) }}">
            @if ($module === 'pengumuman')
                <div class="filter-tabs"><a class="{{ request('arsip') !== '1' ? 'is-active' : '' }}" href="{{ route('announcements.index', request()->except(['arsip', 'page'])) }}">Pengumuman aktif</a><a class="{{ request('arsip') === '1' ? 'is-active' : '' }}" href="{{ route('announcements.index', request()->except(['page']) + ['arsip' => 1]) }}">Arsip pengumuman</a></div>
            @elseif ($module === 'agenda')
                <div class="filter-tabs">
                    @foreach (['akan-datang' => 'Akan datang', 'berlangsung' => 'Berlangsung', 'selesai' => 'Selesai', 'semua' => 'Semua'] as $key => $label)
                        <a class="{{ request('status', 'akan-datang') === $key ? 'is-active' : '' }}" href="{{ route('agenda.index', request()->except(['status', 'page']) + ['status' => $key]) }}">{{ $label }}</a>
                    @endforeach
                </div>
            @elseif ($module === 'potensi')
                <div class="filter-tabs">
                    @foreach (['' => 'Semua', 'umkm' => 'UMKM', 'tourism' => 'Wisata', 'product' => 'Produk unggulan'] as $key => $label)
                        <a class="{{ request('tipe', '') === $key ? 'is-active' : '' }}" href="{{ route('potentials.index', request()->except(['tipe', 'page']) + ($key ? ['tipe' => $key] : [])) }}">{{ $label }}</a>
                    @endforeach
                </div>
            @endif

            <form class="filter-form" method="get" action="{{ route($routeName) }}" role="search">
                <label class="filter-form__search" for="listing-query"><span>Kata kunci</span><input id="listing-query" type="search" name="q" value="{{ $query }}" placeholder="Cari {{ strtolower($definition['title']) }}…" @if($module === 'layanan') data-live-filter @endif></label>
                @if ($categories->isNotEmpty())
                    <label for="listing-category"><span>Kategori</span><select id="listing-category" name="kategori"><option value="">Semua kategori</option>@foreach ($categories as $category)<option value="{{ $category->slug }}" @selected($selectedCategory === $category->slug)>{{ $category->name }}</option>@endforeach</select></label>
                @endif
                @if (in_array($module, ['berita', 'potensi'], true))<label for="listing-sort"><span>Urutkan</span><select id="listing-sort" name="urutan"><option value="terbaru" @selected($sort === 'terbaru')>Terbaru</option><option value="terlama" @selected($sort === 'terlama')>Terlama</option><option value="terpopuler" @selected($sort === 'terpopuler')>Terpopuler</option></select></label>@endif
                @if ($module === 'potensi')<input type="hidden" name="tipe" value="{{ request('tipe') }}">@endif
                @if ($module === 'agenda')<input type="hidden" name="bulan" value="{{ $month->format('Y-m') }}"><input type="hidden" name="status" value="{{ request('status', 'akan-datang') }}">@endif
                @if ($module === 'pengumuman' && request('arsip') === '1')<input type="hidden" name="arsip" value="1">@endif
                <button class="button button--primary" type="submit">Terapkan</button>
            </form>

            @if ($module === 'agenda' && $selectedDate)<p class="selected-date">Agenda tanggal {{ \Illuminate\Support\Carbon::parse($selectedDate)->locale('id')->translatedFormat('d F Y') }} <a href="{{ route('agenda.index', request()->except(['tanggal', 'page'])) }}">Hapus pilihan</a></p>@endif

            @if ($module === 'agenda')<div data-agenda-list>@endif

            @if ($items->count())
                @if ($module === 'pengumuman')
                    <div class="announcement-list">
                        @foreach ($items as $item)
                            <article class="announcement-row"><div><p class="content-card__meta"><time datetime="{{ $item->published_at?->toIso8601String() }}">{{ $item->published_at?->locale('id')->translatedFormat('d F Y') }}</time>@if($item->is_pinned)<span class="badge badge--important"><x-icon name="megaphone" size="16" /> Penting</span>@endif @if($item->expired_at && $item->expired_at->isPast())<span class="badge badge--warning"><x-icon name="circle-alert" size="16" /> Berakhir</span>@endif</p><h2><a href="{{ route('announcements.show', ['slug' => $item->slug]) }}">{{ $item->title }}</a></h2><p>{{ \Illuminate\Support\Str::limit(strip_tags($item->excerpt ?: $item->content), 170) }}</p></div><a class="text-link" href="{{ route('announcements.show', ['slug' => $item->slug]) }}">Baca <x-icon name="arrow-right" size="18" /></a></article>
                        @endforeach
                    </div>
                @else
                    <div class="content-grid content-grid--three">
                        @foreach ($items as $item)
                            @include('public.partials.card', ['item' => $item, 'kind' => match($module) {'berita' => 'news', 'agenda' => 'event', 'layanan' => 'service', 'potensi' => 'potential', default => 'news'}])
                        @endforeach
                    </div>
                @endif
                @include('public.partials.pagination', ['paginator' => $items])
            @else
                @php($emptyTitles = ['berita' => 'Belum ada berita', 'pengumuman' => 'Belum ada pengumuman', 'agenda' => 'Belum ada agenda', 'layanan' => 'Belum ada layanan', 'potensi' => 'Belum ada potensi'])
                @php($hasFilters = request()->hasAny(['q', 'kategori', 'tag', 'arsip', 'urutan', 'bulan', 'tanggal', 'status', 'tipe']))
                @include('public.partials.empty', ['title' => $emptyTitles[$module] ?? 'Belum ada informasi', 'message' => $hasFilters ? 'Coba ubah kata kunci atau filter, atau kunjungi lagi nanti.' : 'Informasi untuk bagian ini belum tersedia. Silakan kunjungi lagi nanti.', 'actionUrl' => $hasFilters ? route($routeName) : null, 'actionLabel' => 'Hapus filter'])
            @endif
            @if ($module === 'agenda')</div>@endif
            @if ($module === 'layanan')<p class="empty-inline" data-live-empty hidden>Tidak ada layanan yang cocok dengan kata kunci tersebut.</p>@endif
        </section>

        @if ($module === 'berita')
            @if ($popular->isNotEmpty() || $categories->isNotEmpty() || $popularTags->isNotEmpty())
                <aside class="listing-sidebar" aria-label="Jelajahi berita">
                    <div class="news-explore">
                        <h2 class="news-explore__title"><x-icon name="sparkles" size="18" /> Jelajahi berita</h2>
                        @if ($popular->isNotEmpty())
                            <section class="news-explore__section" aria-labelledby="popular-news-title">
                                <h3 id="popular-news-title">Berita terpopuler</h3>
                                <ol class="news-explore__list">
                                    @foreach ($popular as $popularPost)
                                        <li>
                                            <span class="news-explore__rank" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                            <div class="news-explore__story">
                                                <a href="{{ route('news.show', ['slug' => $popularPost->slug]) }}">{{ $popularPost->title }}</a>
                                                <small><x-icon name="eye" size="14" /> {{ number_format($popularPost->views_count, 0, ',', '.') }} kali dibaca</small>
                                            </div>
                                        </li>
                                    @endforeach
                                </ol>
                            </section>
                        @endif
                        @if ($categories->isNotEmpty())
                            <section class="news-explore__section" aria-labelledby="news-categories-title">
                                <h3 id="news-categories-title">Kategori</h3>
                                <ul class="news-explore__chips">
                                    @foreach ($categories as $category)
                                        <li><a href="{{ route('news.index', ['kategori' => $category->slug]) }}">{{ $category->name }}</a></li>
                                    @endforeach
                                </ul>
                            </section>
                        @endif
                        @if ($popularTags->isNotEmpty())
                            <section class="news-explore__section" aria-labelledby="popular-news-topics-title">
                                <h3 id="popular-news-topics-title">Topik populer</h3>
                                <ul class="news-explore__chips">
                                    @foreach ($popularTags as $tag)
                                        <li><a href="{{ route('news.index', ['tag' => $tag->slug]) }}">#{{ $tag->name }}</a></li>
                                    @endforeach
                                </ul>
                            </section>
                        @endif
                    </div>
                </aside>
            @endif
        @endif
    </div>
@endsection
