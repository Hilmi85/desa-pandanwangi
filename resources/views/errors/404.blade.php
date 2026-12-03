@extends('public.layout')

@section('content')
    <section class="error-page"><p class="eyebrow">404 · Halaman tidak ditemukan</p><h1>Sepertinya halaman ini tidak ada</h1><p>Periksa kembali alamatnya atau cari informasi lain di situs desa.</p><form class="search-form" method="get" action="{{ route('search') }}" role="search"><label for="error-search">Cari informasi</label><div class="search-form__row"><input id="error-search" name="q" type="search" minlength="3" placeholder="Berita, agenda, layanan…"><button class="button button--primary" type="submit">Cari</button></div></form><a class="button button--secondary" href="{{ route('home') }}">Kembali ke beranda</a></section>
@endsection
