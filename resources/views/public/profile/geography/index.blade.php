@extends('layouts.main')

@section('content')
    @include('public.profile.partials.heading', ['title' => $title, 'subtitle' => $subtitle])

    <div class="profile-page-content">
        @if ($profile && (filled($profile->geography_description) || $profile->area_size_ha || $profile->boundary_north || $profile->boundary_south || $profile->boundary_east || $profile->boundary_west || $profile->altitude || filled($profile->climate_notes) || $profile->boundary_map_media_id))
            @if (filled($profile->geography_description))
                <section class="profile-geography-intro" aria-labelledby="profile-geography-intro-title">
                    <span class="profile-icon-tile"><x-icon name="map" size="22" /></span>
                    <div>
                        <p class="eyebrow">Gambaran wilayah</p>
                        <h2 id="profile-geography-intro-title">Wilayah Desa Pandanwangi</h2>
                        <div class="article-body profile-article">
                            {!! $richText->sanitize($profile->geography_description) !!}
                        </div>
                    </div>
                </section>
            @endif

            @if ($profile->area_size_ha || $profile->altitude || filled($profile->climate_notes))
                <section class="profile-facts-section" aria-labelledby="profile-facts-title">
                    <div class="profile-section-heading">
                        <div>
                            <p class="eyebrow">Karakteristik wilayah</p>
                            <h2 id="profile-facts-title">Kondisi geografis</h2>
                        </div>
                    </div>
                    <div class="stats-grid stats-grid--compact profile-facts">
                        @if ($profile->area_size_ha)
                            <article class="stat-card">
                                <span class="profile-fact-card__icon"><x-icon name="map" size="20" /></span>
                                <strong>{{ number_format((float) $profile->area_size_ha, 2, ',', '.') }} ha</strong>
                                <p>Luas wilayah</p>
                            </article>
                        @endif
                        @if ($profile->altitude)
                            <article class="stat-card">
                                <span class="profile-fact-card__icon"><x-icon name="map-pin" size="20" /></span>
                                <strong>{{ number_format($profile->altitude, 0, ',', '.') }} mdpl</strong>
                                <p>Ketinggian wilayah</p>
                            </article>
                        @endif
                        @if (filled($profile->climate_notes))
                            <article class="stat-card">
                                <span class="profile-fact-card__icon"><x-icon name="sparkles" size="20" /></span>
                                <strong>{{ $profile->climate_notes }}</strong>
                                <p>Kondisi iklim</p>
                            </article>
                        @endif
                    </div>
                </section>
            @endif

            @if ($profile->boundary_north || $profile->boundary_south || $profile->boundary_east || $profile->boundary_west)
                <section class="profile-boundaries" aria-labelledby="profile-boundaries-title">
                    <div class="profile-section-heading">
                        <span class="profile-icon-tile"><x-icon name="map" size="22" /></span>
                        <div>
                            <p class="eyebrow">Letak administratif</p>
                            <h2 id="profile-boundaries-title">Batas wilayah desa</h2>
                            <p>Wilayah yang berbatasan langsung dengan Desa Pandanwangi.</p>
                        </div>
                    </div>
                    <dl class="profile-boundary-grid">
                        @foreach (['north' => 'Utara', 'south' => 'Selatan', 'east' => 'Timur', 'west' => 'Barat'] as $key => $label)
                            @if ($profile->{'boundary_'.$key})
                                <div data-direction="{{ $key }}">
                                    <dt>{{ $label }}</dt>
                                    <dd>{{ $profile->{'boundary_'.$key} }}</dd>
                                </div>
                            @endif
                        @endforeach
                    </dl>
                </section>
            @endif

            @if ($profile->boundaryMapMedia)
                <section class="profile-map-section" aria-labelledby="profile-map-title">
                    <div class="profile-section-heading">
                        <div>
                            <p class="eyebrow">Peta wilayah</p>
                            <h2 id="profile-map-title">Peta batas desa</h2>
                            <p>Tekan peta untuk melihat detail wilayah dengan lebih jelas.</p>
                        </div>
                    </div>
                    <figure class="profile-map-card">
                        <button
                            class="map-image-button profile-map"
                            type="button"
                            data-lightbox-open
                            data-lightbox-src="{{ $profile->boundaryMapMedia->url('medium') }}"
                            data-lightbox-caption="Peta batas wilayah Desa Pandanwangi"
                        >
                            <img
                                src="{{ $profile->boundaryMapMedia->url('medium') }}"
                                alt="{{ $profile->boundaryMapMedia->alt_text ?: 'Peta batas wilayah Desa Pandanwangi' }}"
                                width="{{ $profile->boundaryMapMedia->width ?: 1200 }}"
                                height="{{ $profile->boundaryMapMedia->height ?: 900 }}"
                                loading="lazy"
                            >
                            <span>Perbesar peta</span>
                        </button>
                        <figcaption><x-icon name="map-pin" size="16" /> Peta wilayah administratif Desa Pandanwangi</figcaption>
                    </figure>
                </section>
            @endif
        @else
            @include('public.partials.empty', ['title' => 'Informasi geografis belum tersedia'])
        @endif
    </div>
@endsection
