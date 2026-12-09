@extends('layouts.main')

@section('content')
    @include('public.profile.partials.heading', ['title' => $title, 'subtitle' => $subtitle])

    <div class="profile-page-content profile-overview">
        @if ($profile && filled($profile->history))
            <section class="profile-story-card" aria-labelledby="profile-history-title">
                <div class="profile-story-card__content">
                    <div class="profile-story-card__heading">
                        <span class="profile-icon-tile"><x-icon name="book-open" size="21" /></span>
                        <div>
                            <p class="eyebrow">Sejarah singkat</p>
                            <h2 id="profile-history-title">Mengenal Desa Pandanwangi</h2>
                        </div>
                    </div>
                    <article class="article-body profile-article profile-story-card__excerpt">
                        {!! $richText->sanitize(\Illuminate\Support\Str::limit(strip_tags($profile->history), 620)) !!}
                    </article>
                    <a class="button button--secondary" href="{{ route('profile.section', ['section' => 'sejarah']) }}">
                        Baca sejarah desa
                        <x-icon name="arrow-right" size="18" />
                    </a>
                </div>
            </section>
        @else
            @include('public.partials.empty', [
                'title' => 'Informasi profil belum tersedia',
                'message' => 'Profil desa sedang disiapkan. Silakan kunjungi kembali halaman ini nanti.',
            ])
        @endif

        @if ($highlights->isNotEmpty())
            <section class="profile-highlights" aria-labelledby="profile-highlights-title">
                <div class="profile-section-heading">
                    <div>
                        <p class="eyebrow">Potret desa</p>
                        <h2 id="profile-highlights-title">Pandanwangi dalam angka</h2>
                        <p>Ringkasan informasi desa yang dapat dibaca sekilas.</p>
                    </div>
                    <a class="text-link" href="{{ route('statistics') }}">
                        Lihat statistik lengkap
                        <x-icon name="arrow-right" size="18" />
                    </a>
                </div>

                <div class="profile-highlights__grid">
                    @foreach ($highlights as $highlight)
                        @php
                            $isExampleHighlight = str_starts_with(mb_strtolower((string) $highlight->label), '[contoh]');
                            $highlightLabel = trim((string) preg_replace('/^\[CONTOH\]\s*/iu', '', (string) $highlight->label));
                        @endphp
                        <article class="profile-highlight-card">
                            <span class="profile-highlight-card__icon"><x-icon :name="$highlight->icon ?: 'sparkles'" size="21" /></span>
                            <div class="profile-highlight-card__metric">
                                <strong>{{ $highlight->value }}</strong>
                                @if ($highlight->unit && mb_strtolower($highlight->unit) !== mb_strtolower($highlightLabel))
                                    <span>{{ $highlight->unit }}</span>
                                @endif
                            </div>
                            <p>{{ $highlightLabel }}</p>
                            @if ($isExampleHighlight)
                                <small class="profile-highlight-card__badge">Contoh</small>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
