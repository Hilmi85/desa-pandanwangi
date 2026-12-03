@extends('admin.layout')
@section('title', 'Rincian APBDes '.$budgetYear->year.' | Panel Admin')
@section('content')
<div class="admin-breadcrumb"><a href="{{ route('admin.dashboard') }}">Dashboard</a><span aria-hidden="true">›</span><a href="{{ route('admin.modules.index', 'apbdes') }}">APBDes</a><span aria-hidden="true">›</span><span>{{ $budgetYear->year }}</span></div>
<div class="admin-page-heading">
    <div><p class="eyebrow">Transparansi anggaran</p><h1>APBDes {{ $budgetYear->year }}</h1><p>{{ $budgetYear->title }} · Status: <strong>{{ $budgetYear->status->value === 'published' ? 'Terbit' : 'Draf' }}</strong></p></div>
    <a class="button button--secondary" href="{{ route('admin.modules.index', 'apbdes') }}">Kembali ke daftar tahun</a>
</div>

<div class="admin-summary-grid">
    @foreach($types as $type => $label)
        <article class="admin-card"><p>{{ $label }}</p><strong>Rp{{ number_format($summaryTotals[$type], 0, ',', '.') }}</strong></article>
    @endforeach
    <article class="admin-card"><p>Surplus / defisit</p><strong>Rp{{ number_format($summaryTotals['income'] - $summaryTotals['expense'], 0, ',', '.') }}</strong></article>
</div>
@php($budgetBalance = round($summaryTotals['income'] + $summaryTotals['financing'] - $summaryTotals['expense'], 2))
@if($overBudgetItems->isNotEmpty() || $budgetBalance !== 0.0)
    <section class="admin-alert admin-alert--warning" role="status">
        <strong>Periksa kembali ringkasan anggaran.</strong>
        @if($budgetBalance !== 0.0)<p>Pendapatan ditambah pembiayaan berbeda Rp{{ number_format(abs($budgetBalance), 0, ',', '.') }} dari belanja.</p>@endif
        @if($overBudgetItems->isNotEmpty())<p>Realisasi melebihi anggaran pada: {{ $overBudgetItems->pluck('name')->join(', ') }}.</p>@endif
    </section>
@endif

<nav class="admin-status-tabs" aria-label="Kelompok rincian APBDes">
    @foreach($types as $type => $label)
        <a href="{{ route('admin.budget.show', ['year' => $budgetYear->year, 'type' => $type]) }}" @if($activeType === $type) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>

<section class="admin-card admin-budget-add">
    <div class="admin-section-heading"><div><h2>Tambah rincian {{ strtolower($types[$activeType]) }}</h2><p>Susun sampai tiga tingkat. Jumlah pada bagian induk dihitung dari rincian di bawahnya.</p></div></div>
    <form method="POST" action="{{ route('admin.budget.items.store', $budgetYear->year) }}" class="admin-budget-form">
        @csrf
        <input type="hidden" name="type" value="{{ $activeType }}">
        <label>Induk (opsional)<select name="parent_id"><option value="">Bagian utama</option>@foreach($parentOptions as $id => $label)<option value="{{ $id }}" @selected((string) old('parent_id') === (string) $id)>{{ $label }}</option>@endforeach</select><span class="admin-help">Pilih induk untuk membuat sub-bagian atau uraian.</span></label>
        <label>Kode (opsional)<input name="code" value="{{ old('code') }}" maxlength="255"></label>
        <label>Nama rincian<input name="name" value="{{ old('name') }}" required maxlength="255"></label>
        <label>Anggaran (Rp)<input name="budget_amount" type="number" min="0" step="0.01" value="{{ old('budget_amount', 0) }}" required></label>
        <label>Realisasi (Rp)<input name="realization_amount" type="number" min="0" step="0.01" value="{{ old('realization_amount', 0) }}"></label>
        @foreach(['type', 'parent_id', 'code', 'name', 'budget_amount', 'realization_amount'] as $field)<div>@error($field)<p class="admin-field-error" role="alert">{{ $message }}</p>@enderror</div>@endforeach
        <button class="button button--primary" type="submit">Tambah rincian</button>
    </form>
</section>

<section class="admin-card admin-budget-tree">
    <div class="admin-section-heading"><div><h2>{{ $types[$activeType] }}</h2><p>Anggaran: <strong>Rp{{ number_format($totals['budget'], 0, ',', '.') }}</strong> · Realisasi: <strong>Rp{{ number_format($totals['realization'], 0, ',', '.') }}</strong></p></div></div>
    @if($rows)
        <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th scope="col">Kode</th><th scope="col">Nama rincian</th><th scope="col">Anggaran</th><th scope="col">Realisasi</th><th scope="col">Aksi</th></tr></thead><tbody>
            @foreach($rows as $row)
                @php($item = $row['item'])
                <tr>
                    <td data-label="Kode">{{ $item->code ?: '—' }}</td>
                    <td data-label="Nama rincian"><span class="admin-budget-indent" data-depth="{{ min(4, $row['depth']) }}">{{ $item->name }}</span></td>
                    <td data-label="Anggaran">Rp{{ number_format($row['budget_total'], 0, ',', '.') }}</td>
                    <td data-label="Realisasi">Rp{{ number_format($row['realization_total'], 0, ',', '.') }}</td>
                    <td data-label="Aksi" class="admin-row-actions">
                        @if(auth()->user()->hasPermission('budget_years.update'))<details class="admin-budget-edit"><summary class="button button--secondary button--small">Ubah</summary>
                            <form method="POST" action="{{ route('admin.budget.items.update', [$budgetYear->year, $item->id]) }}" class="admin-budget-form admin-budget-form--edit">
                                @csrf @method('PUT')
                                <input type="hidden" name="type" value="{{ $activeType }}">
                                <label>Induk<select name="parent_id"><option value="">Bagian utama</option>@foreach($parentOptionsByItem[$item->id] as $id => $label)<option value="{{ $id }}" @selected((string) $item->parent_id === (string) $id)>{{ $label }}</option>@endforeach</select></label>
                                <label>Kode<input name="code" value="{{ $item->code }}" maxlength="255"></label>
                                <label>Nama rincian<input name="name" value="{{ $item->name }}" required maxlength="255"></label>
                                @if($item->children->isNotEmpty())<input type="hidden" name="budget_amount" value="{{ $item->budget_amount }}"><input type="hidden" name="realization_amount" value="{{ $item->realization_amount }}"><p class="admin-help">Nilai bagian ini dihitung otomatis dari anaknya.</p>
                                @else<label>Anggaran (Rp)<input name="budget_amount" type="number" min="0" step="0.01" value="{{ $item->budget_amount }}" required></label><label>Realisasi (Rp)<input name="realization_amount" type="number" min="0" step="0.01" value="{{ $item->realization_amount }}"></label>@endif
                                <button class="button button--primary" type="submit">Simpan perubahan</button>
                            </form>
                        </details>@endif
                        @if(auth()->user()->hasPermission('budget_years.delete'))<form method="POST" action="{{ route('admin.budget.items.destroy', [$budgetYear->year, $item->id]) }}" data-confirm="Hapus rincian '{{ $item->name }}'?">@csrf @method('DELETE')<button class="button button--ghost button--small" type="submit">Hapus</button></form>@endif
                    </td>
                </tr>
            @endforeach
        </tbody></table></div>
    @else
        <section class="admin-empty"><span aria-hidden="true">✦</span><h2>Belum ada rincian {{ strtolower($types[$activeType]) }}</h2><p>Tambahkan bagian pertama untuk mulai menyusun APBDes tahun {{ $budgetYear->year }}.</p></section>
    @endif
</section>

@if(!$hasItems && auth()->user()->hasPermission('budget_years.create'))
    <section class="admin-card admin-budget-copy"><h2>Impor rincian dari CSV</h2><p>Unduh template, isi kode induk dan angka tanpa pemisah ribuan, lalu periksa seluruh baris sebelum disimpan.</p>
        <div class="admin-inline-form"><a class="button button--secondary" href="{{ route('admin.budget.template') }}">Unduh template CSV</a>
            <form method="POST" action="{{ route('admin.budget.import.preview', $budgetYear->year) }}" enctype="multipart/form-data">@csrf<label for="budget-csv">Pilih berkas CSV</label><input id="budget-csv" name="file" type="file" accept=".csv,text/csv" required><button class="button button--secondary" type="submit">Periksa isi berkas</button></form>
        </div>
    </section>
@endif

@if(!$hasItems && $otherYears->isNotEmpty() && auth()->user()->hasPermission('budget_years.create'))
    <section class="admin-card admin-budget-copy"><h2>Salin struktur dari tahun sebelumnya</h2><p>Nama bagian dan kode akan disalin. Semua nilai anggaran dan realisasi dimulai dari Rp0.</p>
        <form method="POST" action="{{ route('admin.budget.copy-structure', $budgetYear->year) }}" class="admin-inline-form">@csrf<label for="source-year">Tahun sumber</label><select id="source-year" name="source_year_id" required>@foreach($otherYears as $otherYear)<option value="{{ $otherYear->id }}">{{ $otherYear->year }} — {{ $otherYear->title }}</option>@endforeach</select><button class="button button--secondary" type="submit">Salin struktur</button></form>
    </section>
@endif
@endsection
