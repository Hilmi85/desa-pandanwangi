@extends('layouts.main')

@section('content')
    <article class="static-page"><header class="page-heading"><p class="eyebrow">Informasi desa</p><h1>{{ $page->title }}</h1></header><div class="article-body">@if(filled($page->content)){!! $richText->sanitize($page->content) !!}@else<p class="muted">Informasi belum tersedia untuk halaman ini.</p>@endif</div></article>
@endsection
