@extends('layouts.main')

@section('content')
    <article class="document-detail">
        <header class="page-heading">
            <p class="eyebrow">{{ $document->category?->name ?: 'Dokumen publik' }} · {{ $document->year }}</p>
            <h1>{{ $document->title }}</h1>
            <div class="detail-meta">
                @if($document->document_number)<span>Nomor {{ $document->document_number }}</span>@endif
                <span>{{ strtoupper($document->fileMedia?->extension ?? 'BERKAS') }}</span>
                @if($document->published_at)<time datetime="{{ $document->published_at->toIso8601String() }}">{{ $document->published_at->locale('id')->translatedFormat('d F Y') }}</time>@endif
            </div>
            @if($document->description)<p class="lead">{{ $document->description }}</p>@endif
            <div class="button-row">
                <a class="button button--primary" href="{{ route('documents.download', ['slug' => $document->slug]) }}"><x-icon name="download" size="18" /> Unduh dokumen</a>
                @if($document->fileMedia?->mime_type === 'application/pdf')<a class="button button--secondary" target="_blank" rel="noopener noreferrer" href="{{ route('documents.preview', ['slug' => $document->slug]) }}"><x-icon name="eye" size="18" /> Buka pratinjau PDF</a>@endif
            </div>
        </header>
        @if($document->fileMedia?->mime_type === 'application/pdf')
            <div class="pdf-preview"><iframe src="{{ route('documents.preview', ['slug' => $document->slug]) }}" title="Pratinjau {{ $document->title }}" loading="lazy"></iframe></div>
        @endif
        <p class="document-download-count"><x-icon name="download" size="16" /> {{ number_format($document->download_count, 0, ',', '.') }} kali diunduh</p>
        <div class="share-card transparency-share-card">
            @include('public.partials.share', ['title' => $document->title, 'canonical' => route('documents.show', ['slug' => $document->slug])])
        </div>
    </article>
@endsection
