@extends('public.layout')

@section('content')
    @if (!$budgetYear)
        <header class="page-heading"><p class="eyebrow">Transparansi keuangan desa</p><h1>{{ $title }}</h1><p>Anggaran dan realisasi disajikan sesuai data publik yang tersedia.</p></header>
        @include('public.partials.empty', ['title' => 'Belum ada APBDes yang dipublikasikan', 'message' => 'Informasi anggaran akan tampil setelah tahun anggaran diterbitkan.'])
    @else
    <header class="page-heading"><p class="eyebrow">Transparansi keuangan desa</p><h1>{{ $title }}</h1><p>Anggaran dan realisasi disajikan sesuai data publik yang tersedia.</p></header>
    <div class="budget-toolbar"><form class="year-picker" method="get" action="{{ route('budget.index') }}"><label for="budget-year">Tahun anggaran</label><select id="budget-year" name="tahun">@foreach($years as $year)<option value="{{ $year->year }}" @selected($budgetYear->year === $year->year)>{{ $year->title }}</option>@endforeach</select><button class="button button--secondary" type="submit">Tampilkan</button></form><a class="button button--secondary" href="{{ route('budget.csv', ['year' => $budgetYear->year]) }}">Unduh tabel (CSV)</a></div>
    <section class="budget-summary" aria-label="Ringkasan APBDes">
        @foreach(['income' => 'Pendapatan', 'expense' => 'Belanja', 'financing' => 'Pembiayaan'] as $key => $label)<article class="summary-card"><span>{{ $label }}</span><strong>Rp {{ number_format($totals[$key]['budget'], 0, ',', '.') }}</strong><small>Realisasi Rp {{ number_format($totals[$key]['realization'], 0, ',', '.') }}</small></article>@endforeach
        <article class="summary-card summary-card--highlight"><span>Surplus / defisit anggaran</span><strong>Rp {{ number_format($surplus, 0, ',', '.') }}</strong><small>Selisih pendapatan dan belanja</small></article>
    </section>

    @if($items->isNotEmpty())
        <section class="section-block" aria-labelledby="budget-charts-title"><div class="section-heading"><div><p class="eyebrow">Gambaran visual</p><h2 id="budget-charts-title">Komposisi anggaran</h2></div></div>
            <div class="budget-charts">
                <article class="info-panel"><h3>Anggaran dan realisasi per jenis</h3><div class="bar-chart" aria-label="Perbandingan anggaran dan realisasi APBDes"><div class="bar-chart__legend"><span><i></i>Anggaran</span><span><i></i>Realisasi</span></div>@foreach(['income' => 'Pendapatan', 'expense' => 'Belanja', 'financing' => 'Pembiayaan'] as $key => $label)@php($maxAmount = max(1, $totals['income']['budget'], $totals['expense']['budget'], $totals['financing']['budget']))<div class="bar-chart__row"><span>{{ $label }}</span><div class="bar-chart__values"><progress class="bar-chart__budget" max="100" value="{{ min(100, $totals[$key]['budget'] / $maxAmount * 100) }}" aria-label="Anggaran {{ $label }}"></progress><progress class="bar-chart__realized" max="100" value="{{ min(100, $totals[$key]['realization'] / $maxAmount * 100) }}" aria-label="Realisasi {{ $label }}"></progress></div><strong>Rp {{ number_format($totals[$key]['budget'], 0, ',', '.') }}</strong></div>@endforeach</div><p class="muted">Grafik dibandingkan dengan nilai anggaran terbesar.</p></article>
                <article class="info-panel"><h3>Komposisi pendapatan</h3>
                    @php($pieTotal = max(1, (float) $incomeItems->sum('value')))
                    @php($pieCircumference = 226.195)
                    @php($pieOffset = 0)
                    <div class="budget-pie-layout"><div class="budget-pie" role="img" aria-label="Komposisi pendapatan berdasarkan uraian"><svg viewBox="0 0 100 100" aria-hidden="true"><circle class="budget-pie__track" cx="50" cy="50" r="36"></circle>@foreach($incomeItems as $index => $incomeItem)@php($segment = (float)$incomeItem['value'] / $pieTotal * $pieCircumference)<circle class="budget-pie__segment budget-pie__segment--{{ $index % 6 }}" cx="50" cy="50" r="36" stroke-dasharray="{{ number_format($segment, 3, '.', '') }} {{ number_format($pieCircumference - $segment, 3, '.', '') }}" stroke-dashoffset="-{{ number_format($pieOffset, 3, '.', '') }}"></circle>@php($pieOffset += $segment)@endforeach</svg><span>Rp<br>{{ number_format($totals['income']['budget'], 0, ',', '.') }}</span></div><ul class="budget-pie-legend">@forelse($incomeItems as $index => $incomeItem)<li><i class="budget-pie-legend__swatch budget-pie-legend__swatch--{{ $index % 6 }}"></i><span>{{ $incomeItem['label'] }}</span><strong>Rp {{ number_format((float)$incomeItem['value'], 0, ',', '.') }}</strong></li>@empty<li>Rincian pendapatan belum tersedia.</li>@endforelse</ul></div>
                </article>
                <article class="info-panel"><h3>Belanja per bidang</h3>
                    @php($expenseRows = collect($tree)->filter(fn($row) => $row['item']->type->value === 'expense')->values())
                    @php($maxExpense = max(1, (float) collect($expenseRows)->max(fn($row) => (float)$row['item']->budget_amount)))
                    <div class="expense-bars" aria-label="Anggaran belanja pada tiap bidang">@forelse($expenseRows as $row)<div><span>{{ $row['item']->name }}</span><progress class="expense-bars__progress" max="100" value="{{ min(100, (float)$row['item']->budget_amount / $maxExpense * 100) }}" aria-label="Anggaran {{ $row['item']->name }}"></progress><strong>Rp {{ number_format((float)$row['item']->budget_amount, 0, ',', '.') }}</strong></div>@empty<p>Rincian belanja belum tersedia.</p>@endforelse</div>
                </article>
            </div>
        </section>

        <section class="section-block" aria-labelledby="budget-table-title"><div class="section-heading"><div><p class="eyebrow">Rincian anggaran</p><h2 id="budget-table-title">Anggaran dan realisasi</h2></div></div>
            <div class="responsive-table"><table class="data-table"><thead><tr><th scope="col">Kode</th><th scope="col">Uraian <span class="sr-only">(gunakan tombol untuk membuka rincian)</span></th><th scope="col" class="numeric">Anggaran</th><th scope="col" class="numeric">Realisasi</th><th scope="col">Persentase</th></tr></thead><tbody>@include('public.partials.budget-rows', ['rows' => $tree, 'depth' => 0, 'ancestors' => []])</tbody></table></div>
        </section>
    @else
        @include('public.partials.empty', ['title' => 'Rincian APBDes belum tersedia', 'message' => 'Ringkasan tahun anggaran tersedia, tetapi rincian belum dimasukkan.'])
    @endif

    @if($linkedDocuments->isNotEmpty())<section class="section-block"><div class="section-heading"><div><p class="eyebrow">Dokumen pendukung</p><h2>Unduh dokumen APBDes</h2></div></div><ul class="document-list">@foreach($linkedDocuments as $document)<li><span>{{ $document->title }}</span><a class="button button--secondary" href="{{ route('documents.download', ['slug' => $document->slug]) }}">Unduh</a></li>@endforeach</ul></section>@endif
    @if($budgetYear->notes)<p class="info-panel"><strong>Catatan:</strong> {{ $budgetYear->notes }}</p>@endif
    <p class="muted">Pembaruan data: {{ ($budgetYear->published_at ?: $budgetYear->updated_at)->locale('id')->translatedFormat('d F Y') }}</p>
    @endif
@endsection
