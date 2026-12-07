@extends('layouts.main')

@section('content')
    <article class="hamlet-page"><header class="page-heading"><p class="eyebrow">Profil Desa · Dusun</p><h1>{{ $hamlet->name }}</h1></header>
        @if($hamlet->coverMedia)<figure class="detail-cover"><img src="{{ $hamlet->coverMedia->url('medium') }}" alt="{{ $hamlet->coverMedia->alt_text ?: $hamlet->name }}" width="{{ $hamlet->coverMedia->width ?: 1200 }}" height="{{ $hamlet->coverMedia->height ?: 700 }}" fetchpriority="high"></figure>@endif
        @if($hamlet->description)<p class="lead">{{ $hamlet->description }}</p>@else@include('public.partials.empty', ['title' => 'Informasi dusun belum tersedia', 'message' => 'Profil dusun ini akan ditampilkan setelah informasi dilengkapi.'])@endif
        <div class="stats-grid stats-grid--compact">@if($hamlet->head_name)<article class="stat-card"><strong>{{ $hamlet->head_name }}</strong><p>Kepala dusun</p></article>@endif @if($hamlet->rt_count)<article class="stat-card"><strong>{{ number_format($hamlet->rt_count, 0, ',', '.') }}</strong><p>Jumlah RT</p></article>@endif @if($hamlet->rw_count)<article class="stat-card"><strong>{{ number_format($hamlet->rw_count, 0, ',', '.') }}</strong><p>Jumlah RW</p></article>@endif</div>
    </article>
@endsection
