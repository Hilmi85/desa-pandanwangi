@extends('layouts.main')

@section('content')
    @include('public.profile.partials.heading', ['title' => $title, 'subtitle' => $subtitle])

    <div class="profile-page-content">
        @if ($profile && filled($profile->history))
            <section class="profile-reading-card" aria-labelledby="profile-history-title">
                <header class="profile-reading-card__heading">
                    <span class="profile-icon-tile"><x-icon name="book-open" size="22" /></span>
                    <div>
                        <p class="eyebrow">Jejak Pandanwangi</p>
                        <h2 id="profile-history-title">Sejarah Desa</h2>
                    </div>
                </header>
                <article class="article-body profile-article profile-reading-card__body">
                    {!! $richText->sanitize($profile->history) !!}
                </article>
            </section>
        @else
            @include('public.partials.empty', ['title' => 'Informasi sejarah belum tersedia'])
        @endif
    </div>
@endsection
