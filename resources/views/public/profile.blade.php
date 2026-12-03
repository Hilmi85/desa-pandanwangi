@extends('public.layout')

@section('content')
    <header class="page-heading"><p class="eyebrow">Mengenal desa</p><h1>{{ $title }}</h1><p>Informasi dasar dan gambaran Desa Pandanwangi.</p></header>
    <div class="profile-layout">
        <nav class="profile-nav" aria-label="Bagian profil desa"><h2>Jelajahi profil</h2><ul>@foreach($navigation as $link)<li><a class="{{ $link['active'] ? 'is-active' : '' }}" href="{{ $link['url'] }}" @if($link['active']) aria-current="page" @endif>{{ $link['title'] }}</a></li>@endforeach</ul></nav>
        <div class="profile-content">
            @if ($section === 'overview')
                @if ($profile && filled($profile->history))<section class="article-body"><h2>Sejarah singkat</h2>{!! $richText->sanitize(\Illuminate\Support\Str::limit(strip_tags($profile->history), 1100)) !!}<a class="text-link" href="{{ route('profile.section', ['section' => 'sejarah']) }}">Baca sejarah desa <x-icon name="arrow-right" size="18" /></a></section>@else@include('public.partials.empty', ['title' => 'Informasi profil belum tersedia', 'message' => 'Profil desa sedang disiapkan. Silakan kunjungi kembali halaman ini nanti.'])@endif
                <div class="profile-overview-grid"><a class="overview-tile" href="{{ route('profile.section', ['section' => 'visi-misi']) }}"><span><x-icon name="sparkles" size="24" /></span><strong>Visi dan Misi</strong><span>Tujuan dan arah pembangunan desa <x-icon name="arrow-right" size="16" /></span></a><a class="overview-tile" href="{{ route('profile.section', ['section' => 'geografis']) }}"><span><x-icon name="map" size="24" /></span><strong>Kondisi Geografis</strong><span>Luas wilayah, batas, dan peta <x-icon name="arrow-right" size="16" /></span></a><a class="overview-tile" href="{{ route('profile.section', ['section' => 'demografi']) }}"><span><x-icon name="chart" size="24" /></span><strong>Demografi</strong><span>Gambaran data agregat warga <x-icon name="arrow-right" size="16" /></span></a><a class="overview-tile" href="{{ route('profile.section', ['section' => 'pemerintahan']) }}"><span><x-icon name="users" size="24" /></span><strong>Pemerintahan</strong><span>Perangkat dan struktur desa <x-icon name="arrow-right" size="16" /></span></a></div>
            @elseif ($section === 'sejarah')
                @if ($profile && filled($profile->history))<article class="article-body">{!! $richText->sanitize($profile->history) !!}</article>@else@include('public.partials.empty')@endif
            @elseif ($section === 'visi-misi')
                @if ($profile && (filled($profile->vision) || filled($profile->mission)))
                    @if(filled($profile->vision))<section class="vision-panel"><p class="eyebrow">Visi Desa</p><blockquote>{{ $profile->vision }}</blockquote></section>@endif
                    @if(filled($profile->mission))<section class="article-body"><h2>Misi Desa</h2>{!! $richText->sanitize($profile->mission) !!}</section>@endif
                @else@include('public.partials.empty')@endif
            @elseif ($section === 'geografis')
                @if ($profile && (filled($profile->geography_description) || $profile->area_size_ha || $profile->boundary_north || $profile->boundary_south || $profile->boundary_east || $profile->boundary_west || $profile->altitude || filled($profile->climate_notes) || $profile->boundary_map_media_id))
                    @if(filled($profile->geography_description))<section class="article-body">{!! $richText->sanitize($profile->geography_description) !!}</section>@endif
                    <div class="stats-grid stats-grid--compact">@if($profile->area_size_ha)<article class="stat-card"><strong>{{ number_format((float)$profile->area_size_ha, 2, ',', '.') }} ha</strong><p>Luas wilayah</p></article>@endif @if($profile->altitude)<article class="stat-card"><strong>{{ number_format($profile->altitude, 0, ',', '.') }} mdpl</strong><p>Ketinggian</p></article>@endif @if($profile->climate_notes)<article class="stat-card"><strong>{{ $profile->climate_notes }}</strong><p>Iklim</p></article>@endif</div>
                    <section class="info-panel"><h2>Batas wilayah</h2><dl class="definition-list">@foreach(['north' => 'Utara', 'south' => 'Selatan', 'east' => 'Timur', 'west' => 'Barat'] as $key => $label)@if($profile->{'boundary_'.$key})<div><dt>{{ $label }}</dt><dd>{{ $profile->{'boundary_'.$key} }}</dd></div>@endif @endforeach</dl></section>
                    @if($profile->boundaryMapMedia)<button class="map-image-button" type="button" data-lightbox-open data-lightbox-src="{{ $profile->boundaryMapMedia->url('medium') }}" data-lightbox-caption="Peta batas wilayah Desa Pandanwangi"><img src="{{ $profile->boundaryMapMedia->url('medium') }}" alt="{{ $profile->boundaryMapMedia->alt_text ?: 'Peta batas wilayah Desa Pandanwangi' }}" width="{{ $profile->boundaryMapMedia->width ?: 1200 }}" height="{{ $profile->boundaryMapMedia->height ?: 900 }}" loading="lazy"><span>Perbesar peta</span></button>@endif
                @else@include('public.partials.empty')@endif
            @elseif ($section === 'demografi')
                @if ($profile && filled($profile->demography_description))<p class="lead">{{ $profile->demography_description }}</p>@endif
                @if ($demography->isNotEmpty())<div class="stat-category-grid">@foreach($demography as $category)@if($category->items->isNotEmpty())<section class="info-panel"><h2>{{ $category->name }} <small>{{ $selectedYear }}</small></h2><ul class="stat-list">@foreach($category->items as $stat)<li><span>{{ $stat->label }}</span><strong>{{ number_format((float)$stat->value, 0, ',', '.') }}</strong></li>@endforeach</ul></section>@endif @endforeach</div><a class="button button--secondary" href="{{ route('statistics') }}">Lihat seluruh statistik</a>@else@include('public.partials.empty', ['title' => 'Data demografi belum tersedia'])@endif
                <p class="muted">Halaman ini hanya menampilkan angka agregat, tanpa data pribadi warga.</p>
            @elseif ($section === 'pemerintahan')
                @if ($officials->isNotEmpty())@include('public.partials.official-tree', ['nodes' => $officials, 'level' => 0])@else@include('public.partials.empty', ['title' => 'Struktur pemerintahan belum tersedia'])@endif
            @elseif ($section === 'dusun')
                @if($hamlets->isNotEmpty())<div class="content-grid content-grid--two">@foreach($hamlets as $hamlet)<article class="content-card">@if($hamlet->coverMedia)<a class="content-card__media" href="{{ route('profile.hamlet.show', ['slug' => $hamlet->slug]) }}"><img src="{{ $hamlet->coverMedia->url('medium') }}" alt="{{ $hamlet->coverMedia->alt_text ?: $hamlet->name }}" width="{{ $hamlet->coverMedia->width ?: 800 }}" height="{{ $hamlet->coverMedia->height ?: 520 }}" loading="lazy"></a>@endif<div class="content-card__body"><h2><a href="{{ route('profile.hamlet.show', ['slug' => $hamlet->slug]) }}">{{ $hamlet->name }}</a></h2>@if($hamlet->head_name)<p>Kepala dusun: {{ $hamlet->head_name }}</p>@endif
                @if($hamlet->rt_count || $hamlet->rw_count)<p>{{ $hamlet->rt_count ?: 0 }} RT · {{ $hamlet->rw_count ?: 0 }} RW</p>@endif</div></article>@endforeach</div>@else@include('public.partials.empty', ['title' => 'Informasi dusun belum tersedia'])@endif
            @endif
        </div>
    </div>
@endsection
