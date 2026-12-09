@extends('layouts.main')

@section('content')
    @include('public.profile.partials.heading', ['title' => $title, 'subtitle' => $subtitle])

    <div class="profile-page-content">
        @if ($officials->isNotEmpty())
            <section class="profile-government-panel" aria-labelledby="profile-government-title">
                <header class="profile-government-panel__heading">
                    <span class="profile-icon-tile"><x-icon name="users" size="22" /></span>
                    <div>
                        <p class="eyebrow">Struktur organisasi</p>
                        <h2 id="profile-government-title">Perangkat Desa Pandanwangi</h2>
                        <p>Susunan perangkat yang menjalankan pelayanan dan pemerintahan desa.</p>
                    </div>
                    <span class="profile-government-panel__badge"><x-icon name="landmark" size="16" /> Pemerintah desa</span>
                </header>
                <div class="profile-government-chart">
                    @include('public.partials.official-tree', ['nodes' => $officials, 'level' => 0])
                </div>
            </section>
        @else
            @include('public.partials.empty', ['title' => 'Struktur pemerintahan belum tersedia'])
        @endif
    </div>
@endsection
