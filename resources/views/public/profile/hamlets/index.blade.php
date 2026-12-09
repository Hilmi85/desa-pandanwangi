@extends('layouts.main')

@section('content')
    @include('public.profile.partials.heading', ['title' => $title, 'subtitle' => $subtitle])

    <div class="profile-page-content">
        @if ($hamlets->isNotEmpty())
            <section class="profile-hamlet-list-heading" aria-labelledby="profile-hamlet-list-title">
                <div class="profile-hamlet-list-heading__copy">
                    <span class="profile-icon-tile"><x-icon name="map-pin" size="21" /></span>
                    <div>
                        <p class="eyebrow">Wilayah desa</p>
                        <h2 id="profile-hamlet-list-title">Dusun di Desa Pandanwangi</h2>
                        <p>Jelajahi lingkungan, perangkat, dan informasi di setiap dusun.</p>
                    </div>
                </div>
                <span class="profile-hamlet-count">
                    <strong>{{ str_pad((string) $hamlets->count(), 2, '0', STR_PAD_LEFT) }}</strong>
                    <span>dusun<br>terdaftar</span>
                </span>
            </section>

            <div class="content-grid profile-hamlet-grid">
                @foreach ($hamlets as $hamlet)
                    <article class="content-card profile-hamlet-card">
                        @if ($hamlet->coverMedia)
                            <a class="content-card__media profile-hamlet-card__media" href="{{ route('profile.hamlet.show', ['slug' => $hamlet->slug]) }}">
                                <img
                                    src="{{ $hamlet->coverMedia->url('medium') }}"
                                    alt="{{ $hamlet->coverMedia->alt_text ?: $hamlet->name }}"
                                    width="{{ $hamlet->coverMedia->width ?: 800 }}"
                                    height="{{ $hamlet->coverMedia->height ?: 520 }}"
                                    loading="lazy"
                                >
                                <span class="profile-hamlet-card__media-label">Wilayah dusun</span>
                            </a>
                        @else
                            <a
                                class="content-card__media content-card__media--empty profile-hamlet-card__media profile-hamlet-card__placeholder"
                                href="{{ route('profile.hamlet.show', ['slug' => $hamlet->slug]) }}"
                                aria-label="Lihat profil {{ $hamlet->name }}"
                            >
                                <span class="profile-hamlet-card__placeholder-mark"><x-icon name="map-pin" size="34" />Belum ada foto dusun</span>
                            </a>
                        @endif

                        <div class="content-card__body profile-hamlet-card__body">
                            <p class="eyebrow">Profil wilayah</p>
                            <h3><a href="{{ route('profile.hamlet.show', ['slug' => $hamlet->slug]) }}">{{ $hamlet->name }}</a></h3>
                            @if ($hamlet->head_name)
                                <p class="profile-hamlet-card__head"><span>Kepala dusun</span><strong>{{ $hamlet->head_name }}</strong></p>
                            @endif
                            @if ($hamlet->rt_count || $hamlet->rw_count)
                                <div class="profile-hamlet-card__stats">
                                    <span>{{ number_format($hamlet->rt_count ?: 0, 0, ',', '.') }} RT</span>
                                    <span>{{ number_format($hamlet->rw_count ?: 0, 0, ',', '.') }} RW</span>
                                </div>
                            @endif
                            @if ($hamlet->description)
                                <p class="profile-hamlet-card__description">{{ \Illuminate\Support\Str::limit($hamlet->description, 125) }}</p>
                            @endif
                            <a class="profile-hamlet-card__link" href="{{ route('profile.hamlet.show', ['slug' => $hamlet->slug]) }}">
                                Lihat profil dusun
                                <x-icon name="arrow-right" size="17" />
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            @include('public.partials.empty', ['title' => 'Informasi dusun belum tersedia'])
        @endif
    </div>
@endsection
