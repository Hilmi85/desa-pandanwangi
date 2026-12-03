@extends('public.layout')

@section('content')
    <header class="page-heading"><p class="eyebrow">Transparansi dan arsip</p><h1>{{ $title }}</h1><p>{{ $metaDescription }}</p></header>
    <form class="filter-form" method="get" action="{{ route('documents.index') }}">
        <label class="filter-form__search" for="document-query"><span>Judul atau nomor</span><input id="document-query" name="q" type="search" value="{{ $query }}" placeholder="Cari dokumen…"></label>
        <label for="document-category"><span>Kategori</span><select id="document-category" name="kategori"><option value="">Semua kategori</option>@foreach($categories as $category)<option value="{{ $category->slug }}" @selected($selectedCategory === $category->slug)>{{ $category->name }}</option>@endforeach</select></label>
        <label for="document-year"><span>Tahun</span><select id="document-year" name="tahun"><option value="">Semua tahun</option>@foreach($years as $year)<option value="{{ $year }}" @selected($selectedYear === $year)>{{ $year }}</option>@endforeach</select></label>
        <button class="button button--primary" type="submit">Terapkan</button>
    </form>
    @if($documents->isNotEmpty())
        <div class="document-list">@foreach($documents as $document)<article class="document-row"><span class="document-icon"><x-icon name="file-text" size="24" /></span><div class="document-row__body"><p class="eyebrow">{{ $document->category?->name ?: 'Dokumen publik' }} · {{ $document->year }}</p><h2><a href="{{ route('documents.show', ['slug' => $document->slug]) }}">{{ $document->title }}</a></h2>@if($document->document_number)<p>Nomor {{ $document->document_number }}</p>@endif
        @if($document->description)<p>{{ \Illuminate\Support\Str::limit(strip_tags($document->description), 160) }}</p>@endif
        <p class="muted">{{ strtoupper($document->fileMedia?->extension ?? 'BERKAS') }} · {{ $document->fileMedia ? number_format($document->fileMedia->size_bytes / 1048576, 2, ',', '.').' MB' : 'Ukuran tidak tersedia' }}</p></div><div class="document-row__actions"><a class="button button--secondary" href="{{ route('documents.show', ['slug' => $document->slug]) }}"><x-icon name="eye" size="18" /> Lihat</a><a class="button button--primary" href="{{ route('documents.download', ['slug' => $document->slug]) }}"><x-icon name="download" size="18" /> Unduh</a></div></article>@endforeach</div>
        @include('public.partials.pagination', ['paginator' => $documents])
    @else
        @include('public.partials.empty', ['title' => 'Belum ada dokumen publik', 'message' => 'Dokumen yang telah dipublikasikan akan tersedia di sini.'])
    @endif
@endsection
