@extends('layouts.main')

@section('content')
    @include('public.profile.partials.heading', ['title' => $title, 'subtitle' => $subtitle])

    <div class="profile-page-content">
        @if ($profile && (filled($profile->vision) || filled($profile->mission)))
            @if (filled($profile->vision))
                <section class="vision-panel profile-vision-panel" aria-labelledby="profile-vision-title">
                    <div class="profile-vision-panel__copy">
                        <p class="eyebrow">Arah pembangunan</p>
                        <h2 id="profile-vision-title">Visi Desa</h2>
                        <blockquote>{{ $profile->vision }}</blockquote>
                    </div>
                    <span class="profile-vision-panel__mark" aria-hidden="true"><x-icon name="sparkles" size="58" /></span>
                </section>
            @endif

            @if (filled($profile->mission))
                <section class="profile-mission-card" aria-labelledby="profile-mission-title">
                    <div class="profile-section-heading">
                        <span class="profile-icon-tile"><x-icon name="check" size="21" /></span>
                        <div>
                            <p class="eyebrow">Langkah bersama</p>
                            <h2 id="profile-mission-title">Misi Desa</h2>
                            <p>Komitmen yang menjadi panduan dalam mewujudkan visi desa.</p>
                        </div>
                    </div>
                    <article class="article-body profile-article profile-mission-card__body">
                        {!! $richText->sanitize($profile->mission) !!}
                    </article>
                </section>
            @endif
        @else
            @include('public.partials.empty', ['title' => 'Informasi visi dan misi belum tersedia'])
        @endif
    </div>
@endsection
