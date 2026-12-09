@extends('layouts.main')

@section('content')
    @include('public.profile.partials.heading', ['title' => $title, 'subtitle' => $subtitle])

    <div class="profile-page-content">
        <section class="profile-demography-intro" aria-labelledby="profile-demography-title">
            <span class="profile-icon-tile"><x-icon name="users" size="22" /></span>
            <div class="profile-demography-intro__copy">
                <p class="eyebrow">Data kependudukan</p>
                <h2 id="profile-demography-title">Potret demografi desa</h2>
                <p>{{ $profile?->demography_description ?: 'Ringkasan data kependudukan Desa Pandanwangi berdasarkan kategori yang tersedia.' }}</p>
            </div>
            @if ($selectedYear)
                <span class="profile-year-badge"><x-icon name="calendar" size="15" /> Data tahun {{ $selectedYear }}</span>
            @endif
        </section>

        @php
            $visibleDemography = $demography->filter(
                static fn ($category) => $category->items->isNotEmpty(),
            );
        @endphp

        @if ($visibleDemography->isNotEmpty())
            <div class="profile-demography-grid">
                @foreach ($visibleDemography as $category)
                    <section class="profile-stat-category">
                        <div class="profile-stat-category__heading">
                            <span class="profile-stat-category__icon"><x-icon name="chart" size="19" /></span>
                            <h3>{{ $category->name }}</h3>
                        </div>
                        <ul class="stat-list">
                            @foreach ($category->items as $stat)
                                <li>
                                    <span>{{ $stat->label }}</span>
                                    <strong>{{ number_format((float) $stat->value, 0, ',', '.') }}</strong>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            </div>
            <a class="button button--secondary profile-statistics-link" href="{{ route('statistics') }}">
                Lihat seluruh statistik
                <x-icon name="arrow-right" size="18" />
            </a>
        @else
            @include('public.partials.empty', ['title' => 'Data demografi belum tersedia'])
        @endif

        <aside class="profile-data-note" role="note">
            <x-icon name="circle-help" size="18" />
            <p>Data ditampilkan dalam bentuk agregat dan tidak memuat informasi pribadi warga.</p>
        </aside>
    </div>
@endsection
