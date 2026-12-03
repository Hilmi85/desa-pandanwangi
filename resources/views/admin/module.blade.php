@extends('admin.layout')
@section('title', $definition['title'].' | Panel Admin')
@section('content')
<div class="admin-breadcrumb"><a href="{{ route('admin.dashboard') }}">Dashboard</a><span aria-hidden="true">›</span><span>{{ $definition['title'] }}</span></div>
<div class="admin-page-heading"><div><p class="eyebrow">Pengelolaan konten</p><h1>{{ $isTrash ? 'Sampah: ' : '' }}{{ $definition['title'] }}</h1><p>Kelola informasi {{ strtolower($definition['title']) }} yang ditampilkan di website desa.</p></div>
    @if(!$isTrash && auth()->user()->hasPermission($definition['permission'].'.create'))<a class="button button--primary" href="{{ route('admin.modules.create', $definition['key']) }}">+ Tambah {{ $definition['singular'] }}</a>@endif
</div>
@if(isset($counts['all']))
    <nav class="admin-status-tabs" aria-label="Filter status">
        @foreach(['all' => 'Semua'] + ($definition['status_values'] ?? ['published' => 'Terbit', 'draft' => 'Draf', 'scheduled' => 'Terjadwal', 'archived' => 'Diarsipkan']) + (isset($counts['trash']) ? ['trash' => 'Sampah'] : []) as $key => $label)
            @if($key !== 'trash' || isset($counts['trash']))
                <a href="{{ $key === 'trash' ? route('admin.modules.trash', $definition['key']) : route('admin.modules.index', array_filter(['module' => $definition['key'], 'status' => $key === 'all' ? null : $key])) }}" @if(($isTrash && $key === 'trash') || (!$isTrash && (request('status', 'all') === $key))) aria-current="page" @endif>{{ $label }} <span>{{ $key === 'trash' ? ($counts['trash'] ?? 0) : $counts[$key] }}</span></a>
            @endif
        @endforeach
    </nav>
@endif
<form method="GET" class="admin-filter-bar" role="search">
    @if($isTrash)<input type="hidden" name="trash" value="1">@endif
    @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
    <label class="sr-only" for="module-search">Cari {{ strtolower($definition['title']) }}</label><input id="module-search" name="q" type="search" value="{{ request('q') }}" placeholder="Cari judul atau nama…">
    @if($categories->isNotEmpty())<label for="filter-category">Kategori</label><select id="filter-category" name="category_id"><option value="">Semua kategori</option>@foreach($categories as $id => $name)<option value="{{ $id }}" @selected((string) request('category_id') === (string) $id)>{{ $name }}</option>@endforeach</select>@endif
    @php($typeField = collect($definition['fields'] ?? [])->firstWhere('name', 'type'))
    @if($typeField && isset($typeField['options']))<label for="filter-type">Jenis</label><select id="filter-type" name="type"><option value="">Semua jenis</option>@foreach($typeField['options'] as $value => $label)<option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>@endforeach</select>@endif
    @if(in_array('year', \Illuminate\Support\Facades\Schema::getColumnListing((new $definition['model'])->getTable()), true))<label for="filter-year">Tahun</label><input id="filter-year" name="year" type="number" inputmode="numeric" value="{{ request('year') }}" placeholder="Semua tahun">@endif
    <label for="per-page">Tampilkan</label><select id="per-page" name="per_page"><option value="10" @selected(request('per_page', 10) == 10)>10</option><option value="25" @selected(request('per_page') == 25)>25</option><option value="50" @selected(request('per_page') == 50)>50</option></select>
    <button class="button button--secondary" type="submit">Terapkan</button>
</form>
@if($items->count())
<div class="admin-table-wrap"><table class="admin-table"><thead><tr>
    @foreach($definition['columns'] as $column => $label)<th scope="col">@if(!str_contains($column, '.'))<a href="{{ request()->fullUrlWithQuery(['sort' => $column, 'direction' => request('direction') === 'asc' ? 'desc' : 'asc']) }}">{{ $label }}</a>@else{{ $label }}@endif</th>@endforeach
    <th scope="col">Aksi</th>
</tr></thead><tbody>
@foreach($items as $row)
<tr>
    @foreach($definition['columns'] as $column => $label)
        @php($value = data_get($row, $column))
        <td data-label="{{ $label }}">
            @if($column === 'status')<span class="admin-badge admin-badge--{{ $value?->value ?? $value }}">{{ ['published' => 'Terbit', 'draft' => 'Draf', 'scheduled' => 'Terjadwal', 'archived' => 'Diarsipkan'][$value?->value ?? $value] ?? ($value?->value ?? $value) }}</span>
            @elseif(is_bool($value)){{ $value ? 'Ya' : 'Tidak' }}
            @elseif($value instanceof \Illuminate\Support\Carbon || $value instanceof \DateTimeInterface){{ $value->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}
            @else{{ filled($value) ? $value : '—' }}@endif
        </td>
    @endforeach
    <td data-label="Aksi" class="admin-row-actions">
        @if($isTrash)
            @if(method_exists($row, 'restore') && auth()->user()->hasPermission($definition['permission'].'.restore'))<form method="POST" action="{{ route('admin.modules.restore', [$definition['key'], $row->id]) }}">@csrf<button class="button button--secondary button--small" type="submit">Pulihkan</button></form>@endif
            @if(auth()->user()->hasPermission($definition['permission'].'.force_delete'))<form method="POST" action="{{ route('admin.modules.force-delete', [$definition['key'], $row->id]) }}" data-confirm="Hapus permanen {{ $definition['singular'] }} '{{ data_get($row, $definition['title_column']) }}'? Tindakan ini tidak dapat dibatalkan.">@csrf @method('DELETE')<button class="button button--danger button--small" type="submit">Hapus permanen</button></form>@endif
        @else
            @if($definition['key'] === 'apbdes' && auth()->user()->hasPermission($definition['permission'].'.update'))<a class="button button--secondary button--small" href="{{ route('admin.budget.show', $row->year) }}">Rincian</a>@endif
            @if($definition['key'] === 'galeri' && auth()->user()->hasPermission($definition['permission'].'.update'))<a class="button button--secondary button--small" href="{{ route('admin.gallery.manage', $row->id) }}">Kelola foto</a>@endif
            @if($definition['key'] === 'statistik' && auth()->user()->hasPermission($definition['permission'].'.update'))<a class="button button--secondary button--small" href="{{ route('admin.statistics.data', $row->id) }}">Kelola data</a>@endif
            @if(auth()->user()->hasPermission($definition['permission'].'.update'))<a class="button button--secondary button--small" href="{{ route('admin.modules.edit', [$definition['key'], $row->id]) }}">Ubah</a>@endif
            @if(auth()->user()->hasPermission($definition['permission'].'.delete'))
                @php($recordTitle = data_get($row, $definition['title_column']))
                <form method="POST" action="{{ route('admin.modules.destroy', [$definition['key'], $row->id]) }}" data-confirm="Hapus {{ $definition['singular'] }} '{{ $recordTitle }}'? {{ ($definition['trash'] ?? false) ? 'Item akan dipindahkan ke Sampah.' : 'Data akan dihapus permanen.' }}">@csrf @method('DELETE')<button class="button button--ghost button--small" type="submit">Hapus</button></form>
            @endif
        @endif
    </td>
</tr>
@endforeach
</tbody></table></div>
<div class="admin-pagination">{{ $items->onEachSide(1)->links() }}</div>
@else
    <section class="admin-empty"><span aria-hidden="true">✦</span><h2>{{ $isTrash ? 'Sampah masih kosong' : 'Belum ada '.strtolower($definition['title']) }}</h2><p>{{ $isTrash ? 'Data yang dihapus akan muncul di sini.' : 'Tambahkan informasi pertama agar warga dapat membacanya di website.' }}</p>@if(!$isTrash && auth()->user()->hasPermission($definition['permission'].'.create'))<a class="button button--primary" href="{{ route('admin.modules.create', $definition['key']) }}">Tambah {{ $definition['singular'] }}</a>@endif</section>
@endif
@endsection
