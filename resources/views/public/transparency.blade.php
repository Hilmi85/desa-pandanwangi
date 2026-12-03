@extends('public.layout')

@section('content')
    <header class="page-heading"><p class="eyebrow">Keterbukaan informasi</p><h1>{{ $title }}</h1><p>Anggaran dan dokumen publik Desa Pandanwangi dapat diakses sebagai bentuk transparansi kepada masyarakat.</p></header>
    <section class="transparency-tiles" aria-label="Informasi transparansi">
        <a class="transparency-tile" href="{{ $latestYear ? route('budget.year', ['year' => $latestYear->year]) : route('budget.index') }}"><span><x-icon name="landmark" size="26" /></span><p class="eyebrow">Anggaran desa</p><h2>APBDes @if($latestYear){{ $latestYear->year }}@endif</h2><p>Lihat ringkasan anggaran dan realisasi.</p><strong>Buka APBDes <x-icon name="arrow-right" size="18" /></strong></a>
        <a class="transparency-tile" href="{{ route('documents.index') }}"><span><x-icon name="file-text" size="26" /></span><p class="eyebrow">Arsip publik</p><h2>Dokumen Publik</h2><p>Peraturan, laporan, dan dokumen desa lainnya.</p><strong>Jelajahi dokumen <x-icon name="arrow-right" size="18" /></strong></a>
        <a class="transparency-tile" href="{{ route('statistics') }}"><span><x-icon name="chart" size="26" /></span><p class="eyebrow">Data agregat</p><h2>Statistik Desa</h2><p>Ringkasan data desa menurut tahun dan kategori.</p><strong>Lihat statistik <x-icon name="arrow-right" size="18" /></strong></a>
    </section>
    @if($years->isNotEmpty())<section class="section-block"><div class="section-heading"><div><p class="eyebrow">Tahun anggaran</p><h2>APBDes yang tersedia</h2></div></div><div class="year-chips">@foreach($years as $year)<a href="{{ route('budget.year', ['year' => $year->year]) }}">{{ $year->title }} <x-icon name="arrow-right" size="16" /></a>@endforeach</div></section>@endif
    @if($documents->isNotEmpty())<section class="section-block"><div class="section-heading"><div><p class="eyebrow">Dokumen terbaru</p><h2>Informasi yang dapat diunduh</h2></div><a class="text-link" href="{{ route('documents.index') }}">Semua dokumen <x-icon name="arrow-right" size="18" /></a></div><div class="content-grid content-grid--three">@foreach($documents as $document)@include('public.partials.card', ['item' => $document, 'kind' => 'document'])@endforeach</div></section>@endif
@endsection
