@extends('admin.layout')
@section('title', 'Dashboard | Panel Admin')
@section('content')
<div class="admin-page-heading"><div><p class="eyebrow">Panel pengelolaan desa</p><h1>{{ $greeting }}, {{ auth()->user()->name }}</h1><p>Berikut ringkasan informasi website Desa Pandanwangi.</p></div></div>
<section class="admin-quick-actions" aria-label="Aksi cepat">
    @foreach([['berita', 'Berita'], ['pengumuman', 'Pengumuman'], ['agenda', 'Agenda'], ['galeri', 'Album'], ['dokumen', 'Dokumen']] as [$module, $label])
        @if(auth()->user()->hasPermission((config("admin.modules.{$module}.permission") ?? '').'.create'))<a class="button button--secondary" href="{{ route('admin.modules.create', $module) }}">+ {{ $label }}</a>@endif
    @endforeach
</section>
<section class="admin-summary-grid" aria-label="Ringkasan website">
    @foreach($summary as $label => $value)<article class="admin-card admin-summary-card"><span>{{ $label }}</span><strong>{{ number_format($value, 0, ',', '.') }}</strong></article>@endforeach
</section>
@if($systemWidgets !== null)
    <section class="admin-card" aria-labelledby="admin-system-status-title"><h2 id="admin-system-status-title">Status sistem</h2><div class="admin-summary-grid">@foreach($systemWidgets as $label => $value)<article class="admin-summary-card"><span>{{ $label }}</span><strong>{{ is_numeric($value) ? number_format((float) $value, 0, ',', '.') : $value }}</strong></article>@endforeach</div><a class="button button--secondary button--small" href="{{ route('admin.system.index') }}">Buka Backup &amp; Pemeliharaan</a></section>
@endif
<div class="admin-dashboard-grid">
    <section class="admin-card"><div class="admin-card-heading"><div><h2>Kunjungan website</h2><p>30 hari terakhir</p></div></div>
        <div class="admin-visit-totals"><p><strong>{{ number_format($todayVisits, 0, ',', '.') }}</strong><span>Hari ini</span></p><p><strong>{{ number_format($weekVisits, 0, ',', '.') }}</strong><span>7 hari</span></p><p><strong>{{ number_format($monthVisits, 0, ',', '.') }}</strong><span>30 hari</span></p></div>
        @php($maxVisit = max(1, (int) $visits->max('visits_count')))
        <svg class="admin-chart" viewBox="0 0 600 150" role="img" aria-label="Grafik kunjungan harian selama 30 hari terakhir">
            @foreach($visits as $index => $visit)
                @php($barHeight = max(3, (int) round($visit->visits_count / $maxVisit * 140)))
                <rect x="{{ $index * 20 }}" y="{{ 150 - $barHeight }}" width="13" height="{{ $barHeight }}" rx="3"><title>{{ $visit->date->format('d/m') }}: {{ $visit->visits_count }} kunjungan</title></rect>
            @endforeach
        </svg>
    </section>
    <section class="admin-card"><h2>Halaman populer</h2>
        @forelse($popularPages as $page)<div class="admin-list-row"><span><strong>{{ $page->path }}</strong><small>{{ $page->content_type ?: 'Halaman publik' }}</small></span><b>{{ number_format($page->visits_count, 0, ',', '.') }}</b></div>@empty<p class="admin-muted">Belum ada data kunjungan.</p>@endforelse
    </section>
</div>
<div class="admin-dashboard-grid">
    <section class="admin-card"><h2>Aktivitas terbaru</h2>
        @forelse($activities as $activity)<div class="admin-list-row"><span><strong>{{ $activity->description ?: $activity->action }}</strong><small>{{ $activity->user?->name ?? 'Admin Desa' }} · {{ $activity->created_at?->timezone('Asia/Jakarta')->format('d M Y, H.i') }} WIB</small></span><b>{{ str_replace('_', ' ', $activity->action) }}</b></div>@empty<p class="admin-muted">Aktivitas akan tercatat di sini.</p>@endforelse
    </section>
    <section class="admin-card"><h2>Pengingat konten</h2>
        @php($reminders = collect($freshness)->filter())
        @forelse($reminders as $message => $needsAttention)<div class="admin-reminder"><span aria-hidden="true">ⓘ</span>{{ $message }}</div>@empty<p class="admin-success-text">Semua pengingat konten sudah ditangani.</p>@endforelse
        <a class="button button--secondary" href="{{ route('admin.guide') }}">Buka panduan admin</a>
    </section>
</div>
@if($checklist->contains(false))
    <section class="admin-card admin-onboarding" aria-labelledby="admin-onboarding-title">
        <h2 id="admin-onboarding-title">Lengkapi website desa</h2>
        <p>Daftar ini hilang otomatis setelah semua informasi dasar tersedia.</p>
        <ul>
            @foreach($checklist as $task => $complete)
                <li><span aria-hidden="true">{{ $complete ? '✓' : '○' }}</span><span>{{ $task }}</span>@unless($complete)<span class="admin-badge admin-badge--draft">Belum selesai</span>@endunless</li>
            @endforeach
        </ul>
    </section>
@endif
@endsection
