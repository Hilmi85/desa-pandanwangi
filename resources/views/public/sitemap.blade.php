@extends('public.layout')

@section('content')
    <header class="page-heading"><p class="eyebrow">Jelajahi situs</p><h1>{{ $title }}</h1><p>Daftar halaman dan konten publik Desa Pandanwangi.</p></header>
    <div class="sitemap-grid">
        <section><h2>Halaman utama</h2><ul><li><a href="{{ route('profile.index') }}">Profil Desa</a></li><li><a href="{{ route('news.index') }}">Berita</a></li><li><a href="{{ route('announcements.index') }}">Pengumuman</a></li><li><a href="{{ route('agenda.index') }}">Agenda</a></li><li><a href="{{ route('gallery.index') }}">Galeri</a></li><li><a href="{{ route('transparency.index') }}">Transparansi</a></li><li><a href="{{ route('budget.index') }}">APBDes</a></li><li><a href="{{ route('documents.index') }}">Dokumen Publik</a></li><li><a href="{{ route('services.index') }}">Informasi Layanan</a></li><li><a href="{{ route('potentials.index') }}">Potensi Desa</a></li><li><a href="{{ route('statistics') }}">Statistik Desa</a></li><li><a href="{{ route('contact') }}">Kontak</a></li></ul></section>
        @foreach([['Berita', $news, 'news.show'], ['Pengumuman', $announcements, 'announcements.show'], ['Agenda', $events, 'agenda.show'], ['Galeri', $galleries, 'gallery.show'], ['Dokumen publik', $documents, 'documents.show'], ['Layanan', $services, 'services.show'], ['Potensi Desa', $potentials, 'potentials.show']] as [$label, $records, $routeName])
            <section><h2>{{ $label }}</h2>@if($records->isNotEmpty())<ul>@foreach($records as $record)<li><a href="{{ route($routeName, ['slug' => $record->slug]) }}">{{ $record->title ?? $record->name }}</a></li>@endforeach</ul>@else<p class="muted">Belum ada konten.</p>@endif</section>
        @endforeach
        @if($pages->isNotEmpty())<section><h2>Halaman informasi</h2><ul>@foreach($pages as $page)<li><a href="{{ route('pages.show', ['slug' => $page->slug]) }}">{{ $page->title }}</a></li>@endforeach</ul></section>@endif
    </div>
@endsection
