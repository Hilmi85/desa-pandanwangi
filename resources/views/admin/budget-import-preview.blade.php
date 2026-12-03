@extends('admin.layout')
@section('title', 'Pratinjau Impor APBDes | Panel Admin')
@section('content')
<div class="admin-breadcrumb"><a href="{{ route('admin.dashboard') }}">Dashboard</a><span aria-hidden="true">›</span><a href="{{ route('admin.modules.index', 'apbdes') }}">APBDes</a><span aria-hidden="true">›</span><a href="{{ route('admin.budget.show', $budgetYear->year) }}">{{ $budgetYear->year }}</a><span aria-hidden="true">›</span><span>Pratinjau impor</span></div>
<div class="admin-page-heading"><div><p class="eyebrow">Periksa sebelum menyimpan</p><h1>Pratinjau impor APBDes {{ $budgetYear->year }}</h1><p>Tidak ada data yang disimpan sampai Anda menekan tombol konfirmasi.</p></div><a class="button button--secondary" href="{{ route('admin.budget.show', $budgetYear->year) }}">Kembali ke APBDes</a></div>

@if($rowErrors)
    <section class="admin-alert admin-alert--warning" role="alert"><h2>Perbaiki {{ count($rowErrors) }} masalah berikut</h2><ul>@foreach($rowErrors as $error)<li>@if($error['row'] > 0)Baris {{ $error['row'] }}: @endif{{ $error['message'] }}</li>@endforeach</ul><p>Belum ada rincian yang disimpan. Perbaiki berkas CSV lalu unggah kembali.</p></section>
@endif

@if($rows)
    <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Baris</th><th>Jenis</th><th>Kode</th><th>Nama</th><th>Induk</th><th>Anggaran</th><th>Realisasi</th></tr></thead><tbody>
        @foreach($rows as $row)<tr><td data-label="Baris">{{ $row['line'] }}</td><td data-label="Jenis">{{ ['income' => 'Pendapatan', 'expense' => 'Belanja', 'financing' => 'Pembiayaan'][$row['type']] ?? $row['type'] }}</td><td data-label="Kode">{{ $row['code'] }}</td><td data-label="Nama">{{ $row['name'] }}</td><td data-label="Induk">{{ $row['parent_name'] }}</td><td data-label="Anggaran">Rp{{ is_numeric($row['budget_amount']) ? number_format((float) $row['budget_amount'], 0, ',', '.') : $row['budget_amount'] }}</td><td data-label="Realisasi">Rp{{ is_numeric($row['realization_amount']) ? number_format((float) $row['realization_amount'], 0, ',', '.') : $row['realization_amount'] }}</td></tr>@endforeach
    </tbody></table></div>
@endif

@if(!$rowErrors && $rows)
    <form method="POST" action="{{ route('admin.budget.import.save', $budgetYear->year) }}" class="admin-import-confirm" data-confirm="Simpan semua {{ count($rows) }} rincian APBDes ini?">@csrf<button class="button button--primary" type="submit">Simpan semua rincian</button><a class="button button--secondary" href="{{ route('admin.budget.show', $budgetYear->year) }}">Batalkan impor</a></form>
@endif
@endsection
