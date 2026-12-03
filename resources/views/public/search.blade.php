@extends('public.layout')

@section('content')
    <header class="page-heading"><p class="eyebrow">Temukan informasi</p><h1>{{ $title }}</h1><p>Cari berita, pengumuman, agenda, dokumen, layanan, dan potensi desa.</p></header>
    <form class="search-page-form" method="get" action="{{ route('search') }}" role="search" data-autocomplete data-suggestion-url="{{ route('search.suggestions') }}">
        <label for="search-query">Kata kunci pencarian</label><div class="search-form__row"><input id="search-query" name="q" data-search-input type="search" minlength="3" value="{{ $query }}" autocomplete="off" placeholder="Minimal 3 karakter"><button class="button button--primary" type="submit">Cari informasi</button></div><ul class="suggestions" data-suggestions hidden></ul>
    </form>
    @if (mb_strlen($query) < 3)
        @include('public.partials.empty', ['title' => 'Masukkan minimal 3 karakter', 'message' => 'Ketik kata kunci untuk mencari di seluruh informasi publik desa.'])
    @elseif ($results && $results->total())
        <div class="search-results-heading"><h2>Hasil untuk “{{ $query }}”</h2><p>{{ number_format($results->total(), 0, ',', '.') }} hasil ditemukan</p></div>
        <nav class="filter-tabs search-tabs" aria-label="Filter jenis hasil">
            <a class="{{ !$selectedType ? 'is-active' : '' }}" href="{{ route('search', ['q' => $query]) }}">Semua ({{ array_sum($counts) }})</a>
            @foreach(['news' => 'Berita', 'announcement' => 'Pengumuman', 'agenda' => 'Agenda', 'document' => 'Dokumen', 'service' => 'Layanan', 'potential' => 'Potensi'] as $type => $label)
                @if(($counts[$type] ?? 0) > 0)<a class="{{ $selectedType === $type ? 'is-active' : '' }}" href="{{ route('search', ['q' => $query, 'tipe' => $type]) }}">{{ $label }} ({{ $counts[$type] }})</a>@endif
            @endforeach
        </nav>
        <div class="search-results-list">
            @foreach($results as $result)
                @php($summary = \Illuminate\Support\Str::limit(strip_tags((string) $result->summary), 240))
                @php($safeSummary = e($summary))
                @php($safeTerm = e($query))
                @php($highlighted = preg_replace('~('.preg_quote($safeTerm, '~').')~iu', '<mark>$1</mark>', $safeSummary))
                <article class="search-result"><p class="eyebrow">{{ \App\PublicSearch::typeLabel($result->kind) }} @if($result->published_at)· {{ \Illuminate\Support\Carbon::parse($result->published_at)->locale('id')->translatedFormat('d M Y') }}@endif</p><h3><a href="{{ \App\PublicSearch::resultUrl($result->kind, $result->slug) }}">{{ $result->title }}</a></h3>@if($summary)<p>{!! $highlighted !!}</p>@endif</article>
            @endforeach
        </div>
        @include('public.partials.pagination', ['paginator' => $results])
    @else
        @include('public.partials.empty', ['title' => 'Tidak ada hasil untuk “'.$query.'”', 'message' => 'Coba kata kunci lain seperti berita, agenda, dokumen, layanan, atau nama potensi desa.', 'actionUrl' => route('home'), 'actionLabel' => 'Kembali ke beranda'])
    @endif
@endsection
