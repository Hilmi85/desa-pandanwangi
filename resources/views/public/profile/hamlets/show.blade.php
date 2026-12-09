@extends('layouts.main')

@section('content')
    @include('public.profile.partials.heading', [
        'title' => $hamlet->name,
        'subtitle' => 'Informasi wilayah dan perangkat di Desa Pandanwangi.',
        'section' => 'dusun',
    ])

    <article class="profile-page-content profile-hamlet-detail">
        @if ($hamlet->coverMedia)
            <figure class="profile-hamlet-detail__cover">
                <img
                    src="{{ $hamlet->coverMedia->url('medium') }}"
                    alt="{{ $hamlet->coverMedia->alt_text ?: $hamlet->name }}"
                    width="{{ $hamlet->coverMedia->width ?: 1200 }}"
                    height="{{ $hamlet->coverMedia->height ?: 700 }}"
                    fetchpriority="high"
                >
                <figcaption><x-icon name="map-pin" size="16" /> {{ $hamlet->name }} &middot; Desa Pandanwangi</figcaption>
            </figure>
        @endif

        <div class="profile-hamlet-detail__content">
            @if ($hamlet->description)
                <section class="profile-hamlet-description" aria-labelledby="profile-hamlet-description-title">
                    <span class="profile-icon-tile"><x-icon name="book-open" size="21" /></span>
                    <div>
                        <p class="eyebrow">Tentang wilayah</p>
                        <h2 id="profile-hamlet-description-title">Mengenal {{ $hamlet->name }}</h2>
                        <p>{{ $hamlet->description }}</p>
                    </div>
                </section>
            @else
                @include('public.partials.empty', [
                    'title' => 'Informasi dusun belum tersedia',
                    'message' => 'Profil dusun ini akan ditampilkan setelah informasi dilengkapi.',
                ])
            @endif

            @if ($hamlet->head_name || $hamlet->rt_count || $hamlet->rw_count)
                <section class="profile-hamlet-detail__facts" aria-labelledby="profile-hamlet-facts-title">
                    <div class="profile-section-heading">
                        <div>
                            <p class="eyebrow">Ringkasan wilayah</p>
                            <h2 id="profile-hamlet-facts-title">Informasi dusun</h2>
                        </div>
                    </div>
                    <div class="stats-grid stats-grid--compact profile-hamlet-detail__stats">
                        @if ($hamlet->head_name)
                            <article class="stat-card">
                                <strong>{{ $hamlet->head_name }}</strong>
                                <p>Kepala dusun</p>
                            </article>
                        @endif
                        @if ($hamlet->rt_count)
                            <article class="stat-card">
                                <strong>{{ number_format($hamlet->rt_count, 0, ',', '.') }}</strong>
                                <p>Jumlah RT</p>
                            </article>
                        @endif
                        @if ($hamlet->rw_count)
                            <article class="stat-card">
                                <strong>{{ number_format($hamlet->rw_count, 0, ',', '.') }}</strong>
                                <p>Jumlah RW</p>
                            </article>
                        @endif
                    </div>
                </section>
            @endif

            <a class="button button--quiet profile-hamlet-detail__back" href="{{ route('profile.section', ['section' => 'dusun']) }}">
                <x-icon name="arrow-left" size="18" />
                Kembali ke daftar dusun
            </a>
        </div>
    </article>
@endsection
