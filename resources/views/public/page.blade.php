@extends('public.layout')

@section('content')
    <article class="static-page"><header class="page-heading"><p class="eyebrow">Informasi desa</p><h1>{{ $page->title }}</h1></header><div class="article-body">@if(filled($page->content)){!! $richText->sanitize($page->content) !!}@else<p>Informasi belum tersedia.</p>@endif</div></article>
@endsection
