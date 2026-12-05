@extends('admin.layout')
@section('title', $title.' | Panel Admin')
@section('content')
<div class="admin-breadcrumb"><a href="{{ route('admin.dashboard') }}">Dashboard</a><span aria-hidden="true">›</span><span>{{ $title }}</span></div>
<div class="admin-page-heading"><div><p class="eyebrow">Panel admin</p><h1>{{ $title }}</h1></div></div>

@if($kind === 'settings')
    <div class="tabs admin-settings-tabs" role="tablist" aria-label="Kelompok pengaturan situs">
        @foreach($settingGroups as $index => $group)
            <button id="settings-tab-{{ $group['key'] }}" type="button" role="tab" aria-controls="settings-panel-{{ $group['key'] }}" aria-selected="{{ $index === 0 ? 'true' : 'false' }}" data-settings-tab="{{ $group['key'] }}">{{ $group['label'] }}</button>
        @endforeach
    </div>
    <form method="POST" action="{{ route('admin.settings.update') }}" class="admin-card admin-form admin-settings-form">
        @csrf @method('PUT')
        @foreach($settingGroups as $group)
            <section id="settings-panel-{{ $group['key'] }}" class="admin-settings-panel" role="tabpanel" aria-labelledby="settings-tab-{{ $group['key'] }}" data-settings-panel="{{ $group['key'] }}">
                <h2>{{ $group['label'] }}</h2>
                @forelse($group['settings'] as $setting)
                    @php
                        $settingLabel = $settingLabels[$setting->key] ?? str($setting->key)->replace('_', ' ')->title();
                        $settingValue = $setting->value;
                    @endphp
                    @if($setting->key === 'service_hours')
                        <fieldset class="admin-service-hours"><legend>Jam pelayanan setiap hari</legend>
                            <p class="admin-help">Tandai hari libur. Untuk hari buka, isi jam mulai dan selesai pelayanan.</p>
                            @foreach(['monday' => 'Senin', 'tuesday' => 'Selasa', 'wednesday' => 'Rabu', 'thursday' => 'Kamis', 'friday' => 'Jumat', 'saturday' => 'Sabtu', 'sunday' => 'Minggu'] as $dayKey => $dayLabel)
                                @php
                                    $dayHours = $serviceHours[$dayKey] ?? ['closed' => false, 'open' => '', 'close' => ''];
                                @endphp
                                <div class="admin-service-hours-row" data-service-hours-row>
                                    <strong>{{ $dayLabel }}</strong>
                                    <label class="admin-checkbox"><input type="hidden" name="settings[{{ $setting->id }}][{{ $dayKey }}][closed]" value="0"><input type="checkbox" name="settings[{{ $setting->id }}][{{ $dayKey }}][closed]" value="1" @checked((bool) ($dayHours['closed'] ?? false)) data-service-hours-closed> Libur</label>
                                    <label>Mulai<input type="time" name="settings[{{ $setting->id }}][{{ $dayKey }}][open]" value="{{ $dayHours['open'] ?? '' }}" data-service-hours-time></label>
                                    <label>Selesai<input type="time" name="settings[{{ $setting->id }}][{{ $dayKey }}][close]" value="{{ $dayHours['close'] ?? '' }}" data-service-hours-time></label>
                                    @error('settings.'.$setting->id.'.'.$dayKey.'.open')<p class="admin-field-error" role="alert">{{ $message }}</p>@enderror
                                    @error('settings.'.$setting->id.'.'.$dayKey.'.close')<p class="admin-field-error" role="alert">{{ $message }}</p>@enderror
                                </div>
                            @endforeach
                        </fieldset>
                    @else
                        <div class="admin-field">
                            <label for="setting-{{ $setting->id }}">{{ $settingLabel }}</label>
                            @if($setting->type->value === 'bool')
                                <select id="setting-{{ $setting->id }}" name="settings[{{ $setting->id }}]">
                                    <option value="true" @selected(filter_var($settingValue, FILTER_VALIDATE_BOOLEAN))>Ya, tampilkan</option>
                                    <option value="false" @selected(!filter_var($settingValue, FILTER_VALIDATE_BOOLEAN))>Tidak</option>
                                </select>
                            @elseif($setting->type->value === 'image')
                                <select id="setting-{{ $setting->id }}" name="settings[{{ $setting->id }}]">
                                    <option value="">Belum memilih gambar</option>
                                    @foreach($imageMedia as $media)<option value="{{ $media->id }}" @selected((string) $settingValue === (string) $media->id)>{{ $media->original_name }}{{ $media->alt_text ? ' — '.$media->alt_text : '' }}</option>@endforeach
                                </select>
                                <p class="admin-help">Pilih gambar yang sudah ada di <a href="{{ route('admin.media.index') }}" target="_blank" rel="noopener noreferrer">Pustaka Media</a>.</p>
                            @elseif($setting->type->value === 'json')
                                <textarea id="setting-{{ $setting->id }}" name="settings[{{ $setting->id }}]" rows="4">{{ $settingValue }}</textarea>
                                <p class="admin-help">Gunakan format JSON yang valid.</p>
                            @else
                                <input id="setting-{{ $setting->id }}" name="settings[{{ $setting->id }}]" type="{{ $setting->key === 'email' ? 'email' : (str_ends_with($setting->key, '_url') || $setting->key === 'map_embed_url' ? 'url' : ($setting->key === 'primary_color' ? 'color' : 'text')) }}" value="{{ $settingValue ?: ($setting->key === 'primary_color' ? '#1F7A45' : '') }}" @if($setting->key === 'village_name') required maxlength="255" @endif>
                            @endif
                            @error('settings.'.$setting->id)<p class="admin-field-error" role="alert">{{ $message }}</p>@enderror
                        </div>
                    @endif
                @empty
                    <div class="admin-empty"><h3>Belum ada pengaturan di bagian ini</h3><p>Pengaturan dapat ditambahkan saat konfigurasi website dilengkapi.</p></div>
                @endforelse
            </section>
        @endforeach
        <button class="button button--primary" type="submit">Simpan Pengaturan</button>
    </form>
@elseif($kind === 'menu')
    <div class="admin-heading-actions">
        <form method="POST" action="{{ route('admin.menu.restore-default') }}" data-confirm="Pulihkan menu bawaan? Menu tambahan akan dinonaktifkan, tetapi tetap tersimpan.">@csrf<button class="button button--secondary" type="submit">Kembalikan menu bawaan</button></form>
    </div>
    <section class="admin-card admin-menu-create">
        <h2>Tambah menu</h2>
        <form method="POST" action="{{ route('admin.menu.items.store') }}" class="admin-menu-form" data-menu-form>
            @csrf
            <label>Nama menu<input name="label" maxlength="255" required placeholder="Contoh: Layanan warga"></label>
            <label>Lokasi<select name="location" data-menu-location><option value="header">Menu atas</option><option value="footer">Menu bawah</option></select></label>
            <label>Menu utama<select name="parent_id"><option value="">Jadikan menu utama</option>@foreach($menuParents as $parent)<option value="{{ $parent->id }}" data-menu-parent-location="{{ $parent->location }}">{{ $parent->location === 'header' ? 'Menu atas' : 'Menu bawah' }} · {{ $parent->label }}</option>@endforeach</select></label>
            <label>Tujuan<select name="destination_type" data-menu-destination-type><option value="route">Halaman website</option><option value="page">Halaman statis</option><option value="url">Tautan khusus</option></select></label>
            <label data-menu-destination-field="route">Pilih halaman<select name="route_name">@foreach($menuRoutes as $routeName => $routeLabel)<option value="{{ $routeName }}">{{ $routeLabel }}</option>@endforeach</select></label>
            <label data-menu-destination-field="page">Pilih halaman statis<select name="page_id"><option value="">Pilih halaman</option>@foreach($menuPages as $page)<option value="{{ $page->id }}">{{ $page->title }}</option>@endforeach</select></label>
            <label data-menu-destination-field="url">Alamat tautan<input name="url" maxlength="2048" placeholder="/layanan atau https://contoh.id"></label>
            <label>Buka tautan<select name="target"><option value="_self">Di halaman ini</option><option value="_blank">Di tab baru</option></select></label>
            <label>Urutan<input name="sort_order" type="number" min="1" max="9999" value="1" required></label>
            <label>Status<select name="is_active"><option value="1">Tampilkan</option><option value="0">Sembunyikan</option></select></label>
            <button class="button button--primary" type="submit">Tambah menu</button>
        </form>
    </section>
    <section class="admin-card">
        <div class="admin-section-heading"><div><h2>Susunan menu</h2><p>Menu dapat memiliki satu tingkat submenu. Pilih Ubah untuk mengganti nama, tujuan, lokasi, dan status.</p></div></div>
        <form method="POST" action="{{ route('admin.menu.update') }}" class="admin-menu-order-form">@csrf
            @foreach(['header' => 'Menu atas', 'footer' => 'Menu bawah'] as $location => $locationLabel)
                <section class="admin-menu-sort-group"><h3>{{ $locationLabel }}</h3><div class="admin-menu-sort-list" data-menu-sort-list>
                    @foreach($menus->where('location', $location) as $menu)
                        <div class="admin-menu-sort-item" data-menu-sort-item draggable="true"><span><strong>{{ $menu->label }}</strong><small>{{ $menu->publicUrl() }}</small></span><input type="hidden" name="sort_order[{{ $menu->id }}]" value="{{ $menu->sort_order }}"><span class="admin-menu-order-number">Urutan {{ $menu->sort_order }}</span><div><button class="button button--ghost button--small" type="button" data-menu-sort-move="up">Naik</button><button class="button button--ghost button--small" type="button" data-menu-sort-move="down">Turun</button></div></div>
                    @endforeach
                </div></section>
                @foreach($menus->where('location', $location) as $menu)
                    @if($menu->children->isNotEmpty())<section class="admin-menu-sort-group"><h4>Submenu dari {{ $menu->label }}</h4><div class="admin-menu-sort-list admin-menu-sort-list--child" data-menu-sort-list>
                        @foreach($menu->children as $child)<div class="admin-menu-sort-item" data-menu-sort-item draggable="true"><span><strong>{{ $child->label }}</strong><small>{{ $child->publicUrl() }}</small></span><input type="hidden" name="sort_order[{{ $child->id }}]" value="{{ $child->sort_order }}"><span class="admin-menu-order-number">Urutan {{ $child->sort_order }}</span><div><button class="button button--ghost button--small" type="button" data-menu-sort-move="up">Naik</button><button class="button button--ghost button--small" type="button" data-menu-sort-move="down">Turun</button></div></div>@endforeach
                    </div></section>@endif
                @endforeach
            @endforeach
            @if($menus->isEmpty())<div class="admin-empty"><h3>Belum ada menu navigasi</h3><p>Tambahkan menu pertama untuk membantu warga menemukan informasi penting.</p></div>@endif
            @if($menus->isNotEmpty())<button class="button button--secondary" type="submit">Simpan urutan menu</button>@endif
        </form>
        <div class="admin-menu-editors">
            @foreach($menus as $menu)
                @foreach(collect([$menu])->concat($menu->children) as $menuEntry)
                    @php
                        $linkedPage = $menuPages->first(fn ($page) => $menuEntry->url === '/halaman/'.$page->slug);
                        $destinationType = $menuEntry->route_name ? 'route' : ($linkedPage ? 'page' : 'url');
                    @endphp
                    <details class="admin-menu-editor">
                        <summary>{{ $menuEntry->label }} <small>({{ $menuEntry->location === 'header' ? 'Menu atas' : 'Menu bawah' }})</small></summary>
                        <form method="POST" action="{{ route('admin.menu.items.update', $menuEntry) }}" class="admin-menu-form" data-menu-form>
                            @csrf @method('PUT')
                            <label>Nama menu<input name="label" maxlength="255" value="{{ $menuEntry->label }}" required></label>
                            <label>Lokasi<select name="location" data-menu-location><option value="header" @selected($menuEntry->location === 'header')>Menu atas</option><option value="footer" @selected($menuEntry->location === 'footer')>Menu bawah</option></select></label>
                            <label>Menu utama<select name="parent_id"><option value="">Jadikan menu utama</option>@foreach($menuParents as $parent)@if($parent->id !== $menuEntry->id)<option value="{{ $parent->id }}" data-menu-parent-location="{{ $parent->location }}" @selected((int) $menuEntry->parent_id === $parent->id)>{{ $parent->location === 'header' ? 'Menu atas' : 'Menu bawah' }} · {{ $parent->label }}</option>@endif @endforeach</select></label>
                            <label>Tujuan<select name="destination_type" data-menu-destination-type><option value="route" @selected($destinationType === 'route')>Halaman website</option><option value="page" @selected($destinationType === 'page')>Halaman statis</option><option value="url" @selected($destinationType === 'url')>Tautan khusus</option></select></label>
                            <label data-menu-destination-field="route">Pilih halaman<select name="route_name">@foreach($menuRoutes as $routeName => $routeLabel)<option value="{{ $routeName }}" @selected($menuEntry->route_name === $routeName)>{{ $routeLabel }}</option>@endforeach</select></label>
                            <label data-menu-destination-field="page">Pilih halaman statis<select name="page_id"><option value="">Pilih halaman</option>@foreach($menuPages as $page)<option value="{{ $page->id }}" @selected($linkedPage?->id === $page->id)>{{ $page->title }}</option>@endforeach</select></label>
                            <label data-menu-destination-field="url">Alamat tautan<input name="url" maxlength="2048" value="{{ $menuEntry->url }}" placeholder="/layanan atau https://contoh.id"></label>
                            <label>Buka tautan<select name="target"><option value="_self" @selected($menuEntry->target === '_self')>Di halaman ini</option><option value="_blank" @selected($menuEntry->target === '_blank')>Di tab baru</option></select></label>
                            <label>Urutan<input name="sort_order" type="number" min="1" max="9999" value="{{ $menuEntry->sort_order }}" required></label>
                            <label>Status<select name="is_active"><option value="1" @selected($menuEntry->is_active)>Tampilkan</option><option value="0" @selected(!$menuEntry->is_active)>Sembunyikan</option></select></label>
                            <button class="button button--primary" type="submit">Simpan perubahan</button>
                        </form>
                        <form method="POST" action="{{ route('admin.menu.items.destroy', $menuEntry) }}" data-confirm="Hapus menu '{{ $menuEntry->label }}'?">@csrf @method('DELETE')<button class="button button--danger" type="submit">Hapus menu</button></form>
                    </details>
                @endforeach
            @endforeach
        </div>
    </section>
@elseif($kind === 'media')
    <form method="GET" class="admin-filter-bar"><label for="media-q">Cari media</label><input id="media-q" name="q" type="search" value="{{ request('q') }}" placeholder="Nama berkas atau teks alternatif"><button class="button button--secondary">Cari</button></form>
    <form method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data" class="admin-card admin-upload-form" data-media-upload-form>@csrf
        <h2>Unggah berkas</h2><label for="media-file">Pilih satu atau beberapa gambar/dokumen (maksimal 5 MB per gambar, 10 MB per dokumen)</label><input id="media-file" type="file" name="files[]" accept="image/jpeg,image/png,image/webp,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" multiple required>
        <div class="admin-upload-file-list" data-media-file-list></div>
        <div class="admin-upload-progress" data-upload-progress hidden role="status"><progress max="100" value="0" data-upload-progress-bar></progress><span data-upload-progress-label>0%</span></div>
        <button class="button button--primary" type="submit" data-upload-submit>Unggah berkas</button>
    </form>
    <div class="admin-media-grid">@forelse($mediaItems as $media)<article class="admin-card admin-media-card">
        @if(str_starts_with($media->mime_type, 'image/'))<img src="{{ $media->url('thumbnail') }}" alt="{{ $media->alt_text ?: '' }}" loading="lazy" width="240" height="160">@else<span class="admin-media-file" aria-hidden="true">PDF</span>@endif
        <strong>{{ $media->original_name }}</strong><small>{{ number_format($media->size_bytes / 1024, 0, ',', '.') }} KB · {{ $media->uploadedBy?->name ?? 'Admin Desa' }}</small>
        @if(str_starts_with($media->mime_type, 'image/') && blank($media->alt_text))<p class="admin-field-error">Teks alternatif belum diisi.</p>@endif
        @if($media->uploaded_by === auth()->id() || auth()->user()->isSuperAdmin())
            <form method="POST" action="{{ route('admin.media.update', $media) }}" class="admin-media-alt-form">@csrf @method('PATCH')<label for="media-alt-{{ $media->id }}">Teks alternatif</label><input id="media-alt-{{ $media->id }}" name="alt_text" maxlength="255" value="{{ $media->alt_text }}" @required(str_starts_with($media->mime_type, 'image/'))><button class="button button--secondary button--small" type="submit">Simpan keterangan</button></form>
            <form method="POST" action="{{ route('admin.media.destroy', $media) }}" data-confirm="Hapus berkas '{{ $media->original_name }}'?">@csrf @method('DELETE')<button class="button button--ghost button--small" type="submit">Hapus</button></form>
        @else
            <p class="admin-help">Hanya pengunggah atau Super Admin yang dapat mengubah berkas ini.</p>
        @endif
    </article>@empty<div class="admin-empty"><h2>Belum ada berkas</h2><p>Unggah foto atau dokumen untuk digunakan pada informasi desa.</p></div>@endforelse</div>
    {{ $mediaItems->links('admin.pagination') }}
@elseif($kind === 'messages')
    <div class="admin-card admin-table-wrap"><table class="admin-table"><thead><tr><th>Pengirim</th><th>Kontak</th><th>Pesan</th><th>Waktu</th><th>Status</th></tr></thead><tbody>
        @forelse($messages as $message)<tr><td data-label="Pengirim">{{ $message->name }}</td><td data-label="Kontak">{{ $message->contact }}</td><td data-label="Pesan">{{ $message->message }}</td><td data-label="Waktu">{{ $message->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H.i') }}</td><td data-label="Status">@if(!$message->is_read)<form method="POST" action="{{ route('admin.messages.read', $message) }}">@csrf<button class="button button--secondary button--small">Tandai dibaca</button></form>@else Sudah dibaca @endif</td></tr>@empty<tr><td colspan="5">Belum ada pesan masuk.</td></tr>@endforelse
    </tbody></table></div>{{ $messages->links('admin.pagination') }}
@elseif($kind === 'users')
    @if(session('temporary_password'))<div class="admin-alert admin-alert--warning" role="status"><strong>Akun {{ session('temporary_password.email') }}</strong> (nama pengguna {{ session('temporary_password.username') }}) — kata sandi: <strong>{{ session('temporary_password.password') }}</strong>. Pengguna bisa langsung masuk memakai email dan kata sandi ini; kata sandi tidak akan ditampilkan lagi.</div>@endif
    <form method="POST" action="{{ route('admin.users.store') }}" class="admin-card admin-form admin-user-create">@csrf<h2>Tambah pengguna</h2>
        <label for="user-name">Nama</label><input id="user-name" name="name" required>
        <label for="user-username">Nama pengguna</label><input id="user-username" name="username" autocomplete="off" required>
        <label for="user-email">Email</label><input id="user-email" name="email" type="email" required>
        <label for="user-role">Peran</label><select id="user-role" name="role"><option value="admin_konten">Admin Konten</option><option value="super_admin">Super Admin</option></select>
        <button class="button button--primary" type="submit">Buat akun</button>
    </form>
    <div class="admin-card admin-table-wrap"><table class="admin-table"><thead><tr><th>Nama</th><th>Nama pengguna</th><th>Email</th><th>Peran</th><th>Status</th><th>Login terakhir</th><th>Aksi</th></tr></thead><tbody>
        @foreach($users as $user)<tr><td data-label="Nama">{{ $user->name }}</td><td data-label="Nama pengguna">{{ $user->username }}</td><td data-label="Email">{{ $user->email }}</td><td data-label="Peran">{{ $user->roleLabel() }}</td><td data-label="Status">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}@if($user->locked_until?->isFuture())<small>Terkunci sampai {{ $user->locked_until->timezone('Asia/Jakarta')->format('d/m/Y H.i') }}</small>@endif</td><td data-label="Login terakhir">{{ $user->last_login_at?->timezone('Asia/Jakarta')->format('d/m/Y H.i') ?? 'Belum pernah' }}</td><td data-label="Aksi" class="admin-row-actions">
            @unless($user->is(auth()->user()))
                <form method="POST" action="{{ route('admin.users.role', $user) }}">@csrf @method('PATCH')<label class="sr-only" for="user-role-{{ $user->id }}">Peran {{ $user->name }}</label><select id="user-role-{{ $user->id }}" name="role"><option value="admin_konten" @selected($user->role->value === 'admin_konten')>Admin Konten</option><option value="super_admin" @selected($user->role->value === 'super_admin')>Super Admin</option></select><button class="button button--secondary button--small" type="submit">Simpan peran</button></form>
            @endunless
            <form method="POST" action="{{ route('admin.users.status', $user) }}" data-confirm="{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun '{{ $user->name }}'?">@csrf @method('PATCH')<button class="button button--secondary button--small" type="submit">{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
            @if($user->locked_until?->isFuture())<form method="POST" action="{{ route('admin.users.unlock', $user) }}">@csrf<button class="button button--secondary button--small" type="submit">Buka kunci</button></form>@endif
            @unless($user->is(auth()->user()))<form method="POST" action="{{ route('admin.users.password.reset', $user) }}" data-confirm="Buat kata sandi baru untuk '{{ $user->name }}'?">@csrf<button class="button button--secondary button--small" type="submit">Atur ulang kata sandi</button></form><form method="POST" action="{{ route('admin.users.destroy', $user) }}" data-confirm="Hapus akun '{{ $user->name }}'? Akun akan dipindahkan ke Sampah.">@csrf @method('DELETE')<button class="button button--danger button--small" type="submit">Hapus akun</button></form>@endunless
        </td></tr>@endforeach
    </tbody></table></div>{{ $users->links('admin.pagination') }}
@elseif($kind === 'audit')
    <form method="GET" class="admin-filter-bar"><label for="audit-q">Cari aktivitas</label><input id="audit-q" name="q" type="search" maxlength="100" value="{{ request('q') }}"><label for="audit-user">Pengguna</label><select id="audit-user" name="user_id"><option value="">Semua pengguna</option>@foreach($auditUsers as $auditUser)<option value="{{ $auditUser->id }}" @selected(request('user_id') == $auditUser->id)>{{ $auditUser->name }}</option>@endforeach</select><label for="audit-action">Jenis aksi</label><input id="audit-action" name="action" maxlength="50" value="{{ request('action') }}"><label for="audit-module">Modul</label><select id="audit-module" name="module"><option value="">Semua modul</option>@foreach($auditModules as $auditModule)<option value="{{ $auditModule }}" @selected(request('module') === $auditModule)>{{ $auditModule }}</option>@endforeach</select><label for="audit-from">Dari tanggal</label><input id="audit-from" name="from_date" type="date" value="{{ request('from_date') }}"><label for="audit-to">Sampai tanggal</label><input id="audit-to" name="to_date" type="date" value="{{ request('to_date') }}"><button class="button button--secondary" type="submit">Terapkan filter</button></form>
    <form method="GET" action="{{ route('admin.audit.export') }}" class="admin-filter-bar"><label for="audit-export-from">Ekspor dari tanggal</label><input id="audit-export-from" name="from_date" type="date" required><label for="audit-export-to">Sampai tanggal</label><input id="audit-export-to" name="to_date" type="date" required><button class="button button--secondary" type="submit">Unduh CSV (maksimal 90 hari)</button></form>
    <div class="admin-card admin-table-wrap"><table class="admin-table"><thead><tr><th>Waktu (WIB)</th><th>Pengguna</th><th>Aksi</th><th>Modul</th><th>Uraian</th><th>IP</th><th>Perubahan</th></tr></thead><tbody>@forelse($logs as $log)<tr><td data-label="Waktu">{{ $log->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H.i') }}</td><td data-label="Pengguna">{{ $log->user?->name ?? 'Admin Desa' }}</td><td data-label="Aksi">{{ str_replace('_', ' ', $log->action) }}</td><td data-label="Modul">{{ $log->entity_type }}</td><td data-label="Uraian">{{ $log->description }}</td><td data-label="IP">{{ $log->ip_address }}</td><td data-label="Perubahan">@if($log->old_values !== null || $log->new_values !== null)<details><summary>Lihat nilai</summary><dl>@foreach(array_unique(array_merge(array_keys($log->old_values ?? []), array_keys($log->new_values ?? []))) as $field)<dt>{{ $field }}</dt><dd>Sebelumnya: <code>{{ is_array($log->old_values[$field] ?? null) ? json_encode($log->old_values[$field], JSON_UNESCAPED_UNICODE) : ($log->old_values[$field] ?? 'Kosong') }}</code><br>Sesudahnya: <code>{{ is_array($log->new_values[$field] ?? null) ? json_encode($log->new_values[$field], JSON_UNESCAPED_UNICODE) : ($log->new_values[$field] ?? 'Kosong') }}</code></dd>@endforeach</dl></details>@else—@endif</td></tr>@empty<tr><td colspan="7">Belum ada aktivitas.</td></tr>@endforelse</tbody></table></div>{{ $logs->links('admin.pagination') }}
@elseif($kind === 'system')
    <div class="admin-summary-grid"><article class="admin-card admin-summary-card"><span>Penyimpanan media</span><strong>{{ number_format($storageBytes / 1048576, 1, ',', '.') }} MB</strong></article><article class="admin-card admin-summary-card"><span>Mode aplikasi</span><strong>{{ app()->environment() }}</strong></article></div>
      @if($latestBackup === null || $latestBackup->status !== 'succeeded' || $backupIsStale)<div class="admin-alert admin-alert--warning" role="status">@if($latestBackup === null)Belum ada backup yang berhasil dibuat.@elseif($latestBackup->status !== 'succeeded')Backup terakhir gagal. Buat backup baru dan periksa ruang penyimpanan.@else Backup terakhir lebih dari tujuh hari lalu. Buat backup terbaru.@endif</div>@endif
      @if($errors->has('backup'))<div class="admin-alert admin-alert--error" role="alert">{{ $errors->first('backup') }}</div>@endif
      <section class="admin-card"><div class="admin-section-heading"><div><h2>Backup database dan berkas</h2><p>Backup otomatis berjalan setiap hari pukul 02.00. Berkas hanya dapat diunduh oleh Super Admin.</p></div><form method="POST" action="{{ route('admin.system.backups.create') }}" data-confirm="Buat backup database dan semua berkas unggahan sekarang?">@csrf<button class="button button--primary" type="submit">Buat Backup Sekarang</button></form></div>
      <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Waktu (WIB)</th><th>Status</th><th>Ukuran</th><th>Dibuat oleh</th><th>Aksi</th></tr></thead><tbody>@forelse($backups as $backup)<tr><td data-label="Waktu">{{ \Illuminate\Support\Carbon::parse($backup->created_at)->timezone('Asia/Jakarta')->format('d/m/Y H.i') }}</td><td data-label="Status">{{ $backup->status === 'succeeded' ? 'Berhasil' : ($backup->status === 'running' ? 'Sedang diproses' : 'Gagal') }}@if($backup->status === 'failed' && $backup->error_message)<small>{{ $backup->error_message }}</small>@endif</td><td data-label="Ukuran">{{ $backup->status === 'succeeded' ? number_format($backup->size_bytes / 1048576, 1, ',', '.').' MB' : '—' }}</td><td data-label="Dibuat oleh">{{ $backup->creator_name ?? 'Otomatis' }}</td><td data-label="Aksi">@if($backup->status === 'succeeded')<a class="button button--secondary button--small" href="{{ route('admin.system.backups.download', $backup->id) }}">Unduh backup</a>@else—@endif</td></tr>@empty<tr><td colspan="5">Belum ada riwayat backup.</td></tr>@endforelse</tbody></table></div>{{ $backups->links('admin.pagination') }}
      <p class="admin-help">Prosedur pemulihan tersedia di <code>docs/operasional.md</code>. Simpan salinan backup di lokasi terpisah secara berkala.</p></section>
    <section class="admin-card"><h2>Mode pemeliharaan</h2><p>Status saat ini: <strong>{{ $maintenanceMode ? 'Aktif' : 'Nonaktif' }}</strong></p><p>Ketika aktif, warga melihat pemberitahuan perbaikan. Panel admin tetap dapat dibuka.</p><form method="POST" action="{{ route('admin.system.maintenance') }}" data-confirm="{{ $maintenanceMode ? 'Matikan mode pemeliharaan dan buka website untuk warga?' : 'Aktifkan mode pemeliharaan untuk website publik?' }}">@csrf<button class="button {{ $maintenanceMode ? 'button--secondary' : 'button--primary' }}" type="submit">{{ $maintenanceMode ? 'Matikan mode pemeliharaan' : 'Aktifkan mode pemeliharaan' }}</button></form></section>
      <section class="admin-card"><h2>Pemeliharaan aplikasi</h2><p>Membersihkan cache konfigurasi, route, tampilan, dan cache aplikasi.</p><form method="POST" action="{{ route('admin.system.cache') }}" data-confirm="Bersihkan cache aplikasi sekarang?">@csrf<button class="button button--primary" type="submit">Bersihkan Cache</button></form></section>
@elseif($kind === 'guide')
    <div class="admin-guide-grid">
        @foreach([['Menulis berita', 'Pilih Berita, tekan Tambah Berita, isi judul dan isi, tentukan kategori, lalu pilih Simpan sebagai draf atau Terbitkan.'], ['Mengunggah foto galeri', 'Unggah foto melalui Pustaka Media terlebih dahulu. Lengkapi teks alternatif, lalu pilih foto tersebut saat mengisi album.'], ['Mengelola APBDes', 'Pilih APBDes, buka tahun anggaran, masukkan angka sesuai dokumen resmi, lalu periksa kembali sebelum diterbitkan.'], ['Memperbarui statistik', 'Pilih Statistik Desa, perbarui kategori dan nilai agregat. Jangan masukkan data pribadi warga.'], ['Mengganti banner', 'Pilih Banner Beranda, tambah atau ubah banner, unggah gambar dan atur periode tayang. Maksimal lima banner aktif.'], ['Mengubah jam pelayanan', 'Buka Pengaturan Situs dan ubah pengaturan jam pelayanan. Periksa tampilan kontak setelah menyimpan.']] as [$heading, $text])<details class="admin-card"><summary>{{ $heading }}</summary><p>{{ $text }}</p></details>@endforeach
    </div>
@endif
@endsection
