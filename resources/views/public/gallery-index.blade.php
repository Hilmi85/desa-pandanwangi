@extends('public.layout')

@section('content')
    <header class="page-heading"><p class="eyebrow">Cerita dalam gambar</p><h1>{{ $title }}</h1><p>{{ $metaDescription }}</p></header>
    <form class="filter-form" method="get" action="{{ route('gallery.index') }}">
        <label class="filter-form__search" for="gallery-query"><span>Cari album</span><input id="gallery-query" name="q" type="search" value="{{ $query }}" placeholder="Nama album…"></label>
        <label for="gallery-category"><span>Kategori</span><select id="gallery-category" name="kategori"><option value="">Semua kategori</option>@foreach($categories as $category)<option value="{{ $category->slug }}" @selected($selectedCategory === $category->slug)>{{ $category->name }}</option>@endforeach</select></label>
        <label for="gallery-year"><span>Tahun</span><select id="gallery-year" name="tahun"><option value="">Semua tahun</option>@foreach($years as $year)<option value="{{ $year }}" @selected($selectedYear === $year)>{{ $year }}</option>@endforeach</select></label>
        <button class="button button--primary" type="submit">Terapkan</button>
    </form>
    @if($albums->isNotEmpty())
        <div class="content-grid content-grid--three gallery-albums">@foreach($albums as $album)@include('public.partials.card', ['item' => $album, 'kind' => 'gallery'])@endforeach</div>
        @include('public.partials.pagination', ['paginator' => $albums])
    @else
        @include('public.partials.empty', ['title' => 'Belum ada album galeri', 'message' => 'Album foto dan video kegiatan desa akan muncul di halaman ini setelah diterbitkan.'])
    @endif
@endsection
