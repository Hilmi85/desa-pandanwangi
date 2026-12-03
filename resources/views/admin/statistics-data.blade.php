<div>
    <!-- It is never too late to be what you might have been. - George Eliot -->
</div>
@extends('admin.layout')

@section('title', 'Data '.$category->name.' | Panel Admin')

@section('content')
    <div class="admin-breadcrumb"><a href="{{ route('admin.dashboard') }}">Dashboard</a><span aria-hidden="true">›</span><a href="{{ route('admin.modules.index', 'statistik') }}">Statistik Desa</a><span aria-hidden="true">›</span><span>{{ $category->name }}</span></div>
    <div class="admin-page-heading">
        <div><p class="eyebrow">Data per tahun</p><h1>{{ $category->name }}</h1><p>Masukkan angka agregat. Jangan masukkan data pribadi warga.</p></div>
        <div class="admin-heading-actions"><a class="button button--secondary" href="{{ route('admin.modules.index', 'statistik') }}">Kembali ke kategori</a><a class="button button--secondary" href="{{ route('admin.statistics.template') }}">Unduh template CSV</a></div>
    </div>

    <form method="GET" class="admin-filter-bar admin-statistics-year-picker">
        <label for="statistics-year">Tahun data</label>
        <select id="statistics-year" name="year">@foreach($years as $availableYear)<option value="{{ $availableYear }}" @selected((int) $availableYear === $year)>{{ $availableYear }}</option>@endforeach @if(!$years->contains($year))<option value="{{ $year }}" selected>{{ $year }}</option>@endif</select>
        <button class="button button--secondary" type="submit">Tampilkan</button>
    </form>

    <div class="admin-statistics-grid-layout">
        <section class="admin-card">
            <div class="admin-section-heading"><div><h2>Data tahun {{ $year }}</h2><p>Tambahkan baris untuk label baru. Urutan baris juga menjadi urutan tampil di website.</p></div><button class="button button--secondary button--small" type="button" data-statistics-add>Tambah baris</button></div>
            <form method="POST" action="{{ route('admin.statistics.data.update', $category) }}" class="admin-statistics-form">
                @csrf @method('PUT')
                <input type="hidden" name="year" value="{{ $year }}">
                <div class="admin-table-wrap"><table class="admin-table admin-statistics-table"><thead><tr><th>Nama data</th><th>Nilai</th><th>Aksi</th></tr></thead><tbody data-statistics-grid>
                    @foreach($items as $index => $item)
                        <tr data-statistics-row><td data-label="Nama data"><input name="items[{{ $index }}][id]" type="hidden" value="{{ $item->id }}"><label class="sr-only" for="statistics-label-{{ $item->id }}">Nama data baris {{ $index + 1 }}</label><input id="statistics-label-{{ $item->id }}" name="items[{{ $index }}][label]" value="{{ $item->label }}" maxlength="255" required></td><td data-label="Nilai"><label class="sr-only" for="statistics-value-{{ $item->id }}">Nilai baris {{ $index + 1 }}</label><input id="statistics-value-{{ $item->id }}" name="items[{{ $index }}][value]" type="number" min="0" step="any" value="{{ $item->value }}" required></td><td data-label="Aksi"><button class="button button--danger button--small" type="button" data-statistics-remove>Hapus baris</button></td></tr>
                    @endforeach
                </tbody></table></div>
                <template data-statistics-row-template><tr data-statistics-row><td data-label="Nama data"><label class="sr-only" data-statistics-label-label>Nama data baru</label><input data-statistics-label name="items[__INDEX__][label]" maxlength="255" placeholder="Contoh: Jumlah penduduk"></td><td data-label="Nilai"><label class="sr-only" data-statistics-value-label>Nilai baru</label><input data-statistics-value name="items[__INDEX__][value]" type="number" min="0" step="any" placeholder="0"></td><td data-label="Aksi"><button class="button button--danger button--small" type="button" data-statistics-remove>Hapus baris</button></td></tr></template>
                <div data-statistics-delete-ids></div>
                <div class="admin-heading-actions"><button class="button button--primary" type="submit">Simpan data tahun {{ $year }}</button></div>
            </form>
        </section>

        <section class="admin-card admin-statistics-chart"><h2>Pratinjau grafik</h2><p>Pratinjau ini mengikuti nilai yang sedang diisi.</p>
            <div data-statistics-chart>
                @php
                    $chartMaximum = max(1, (float) ($items->max('value') ?? 1));
                @endphp
                @forelse($items as $item)<div class="admin-statistics-chart-row"><span>{{ $item->label }}</span><progress max="{{ $chartMaximum }}" value="{{ $item->value }}" data-statistics-chart-value></progress><strong>{{ number_format((float) $item->value, 0, ',', '.') }}</strong></div>@empty<p class="admin-muted">Tambahkan data untuk melihat pratinjau.</p>@endforelse
            </div>
        </section>
    </div>

    <section class="admin-card admin-statistics-tools">
        <h2>Salin data dari tahun sebelumnya</h2><p>Salinan membawa nama dan nilai data sebagai titik awal. Periksa angka tahun baru sebelum digunakan.</p>
        <form method="POST" action="{{ route('admin.statistics.data.copy', $category) }}" class="admin-inline-form" data-confirm="Salin seluruh baris data ke tahun tujuan?">
            @csrf<label>Tahun sumber<select name="source_year" required>@foreach($years as $availableYear)<option value="{{ $availableYear }}" @selected((int) $availableYear === $year)>{{ $availableYear }}</option>@endforeach</select></label><label>Tahun tujuan<input type="number" name="target_year" min="1900" max="2100" value="{{ $year + 1 }}" required></label><button class="button button--secondary" type="submit">Salin data</button>
        </form>
    </section>

    <section class="admin-card admin-statistics-tools">
        <h2>Impor dari CSV</h2><p>Unduh template, isi kolom <code>label</code> dan <code>value</code>, lalu periksa semua baris sebelum disimpan. Impor mengganti data untuk tahun yang dipilih.</p>
        <form method="POST" action="{{ route('admin.statistics.data.import.preview', $category) }}" enctype="multipart/form-data" class="admin-inline-form">
            @csrf<input type="hidden" name="year" value="{{ $year }}"><label for="statistics-csv">Berkas CSV<input id="statistics-csv" type="file" name="file" accept=".csv,.txt,text/csv" required></label><button class="button button--secondary" type="submit">Periksa berkas</button>
        </form>
        @if($importPreview)
            <div class="admin-import-preview" role="status"><h3>Pratinjau tahun {{ $importPreview['year'] }}</h3>
                @if($importPreview['errors'] !== [])<p class="admin-field-error">Perbaiki kesalahan ini pada berkas, lalu periksa ulang:</p><ul>@foreach($importPreview['errors'] as $error)<li>{{ $error }}</li>@endforeach</ul>
                @else
                    <p>{{ count($importPreview['rows']) }} baris siap disimpan. Data lama tahun ini akan diganti.</p>
                    <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Nama data</th><th>Nilai</th></tr></thead><tbody>@foreach($importPreview['rows'] as $row)<tr><td data-label="Nama data">{{ $row['label'] }}</td><td data-label="Nilai">{{ number_format($row['value'], 2, ',', '.') }}</td></tr>@endforeach</tbody></table></div>
                    <form method="POST" action="{{ route('admin.statistics.data.import.save', $category) }}" data-confirm="Simpan impor dan ganti seluruh data tahun {{ $importPreview['year'] }}?">@csrf<button class="button button--primary" type="submit">Simpan hasil impor</button></form>
                @endif
            </div>
        @endif
    </section>
@endsection
