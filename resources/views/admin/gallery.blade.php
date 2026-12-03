@extends('admin.layout')
@section('title', 'Kelola Galeri '.$gallery->title.' | Panel Admin')
@section('content')
<div class="admin-breadcrumb"><a href="{{ route('admin.dashboard') }}">Dashboard</a><span aria-hidden="true">›</span><a href="{{ route('admin.modules.index', 'galeri') }}">Galeri</a><span aria-hidden="true">›</span><a href="{{ route('admin.modules.edit', ['galeri', $gallery->id]) }}">{{ $gallery->title }}</a><span aria-hidden="true">›</span><span>Foto dan video</span></div>
<div class="admin-page-heading"><div><p class="eyebrow">Album kegiatan</p><h1>Foto dan video</h1><p>{{ $gallery->title }} · {{ $items->count() }} item</p></div><div class="admin-heading-actions"><a class="button button--secondary" href="{{ route('admin.modules.edit', ['galeri', $gallery->id]) }}">Ubah detail album</a><a class="button button--secondary" href="{{ route('admin.modules.index', 'galeri') }}">Kembali ke galeri</a></div></div>

<section class="admin-card admin-gallery-add">
    <div class="admin-section-heading"><div><h2>Tambah banyak foto</h2><p>Foto diambil dari Pustaka Media. Untuk mengunggah dari HP, buka pustaka di tab baru lalu kembali ke halaman ini.</p></div><a class="button button--secondary" href="{{ route('admin.media.index') }}" target="_blank" rel="noopener noreferrer">Buka Pustaka Media</a></div>
    @if($availableMedia->isNotEmpty())
        <form method="POST" action="{{ route('admin.gallery.photos.store', $gallery->id) }}" class="admin-gallery-media-form">
            @csrf
            <div class="admin-gallery-media-grid">
                @foreach($availableMedia as $media)
                    <label class="admin-gallery-media-choice">
                        <span><input type="checkbox" name="media_ids[]" value="{{ $media->id }}"> Pilih foto</span>
                        <img src="{{ $media->url('thumbnail') }}" alt="" loading="lazy" width="160" height="120">
                        <strong>{{ $media->original_name }}</strong>
                        <input type="text" name="captions[{{ $media->id }}]" value="{{ $media->alt_text }}" maxlength="500" placeholder="Keterangan foto (opsional)" aria-label="Keterangan {{ $media->original_name }}">
                    </label>
                @endforeach
            </div>
            @error('media_ids')<p class="admin-field-error" role="alert">{{ $message }}</p>@enderror
            <button class="button button--primary" type="submit">Tambahkan foto terpilih</button>
        </form>
    @else
        <div class="admin-empty"><h3>Belum ada foto yang bisa ditambahkan</h3><p>Unggah foto ke Pustaka Media terlebih dahulu. Foto yang sudah ada di album ini tidak ditampilkan lagi.</p></div>
    @endif
</section>

<section class="admin-card admin-gallery-video-add">
    <h2>Tambahkan video YouTube</h2>
    <form method="POST" action="{{ route('admin.gallery.videos.store', $gallery->id) }}" class="admin-gallery-video-form">@csrf
        <label for="gallery-video-url">Tautan YouTube<input id="gallery-video-url" name="video_url" type="url" value="{{ old('video_url') }}" placeholder="https://youtu.be/…" required><span class="admin-help">Tautan dari youtube.com atau youtu.be diterima. Video akan dimuat saat pengunjung menekan tombol putar.</span></label>
        <label for="gallery-video-caption">Keterangan (opsional)<input id="gallery-video-caption" name="caption" value="{{ old('caption') }}" maxlength="500"></label>
        @error('video_url')<p class="admin-field-error" role="alert">{{ $message }}</p>@enderror
        <button class="button button--secondary" type="submit">Tambahkan video</button>
    </form>
</section>

<section class="admin-card admin-gallery-items">
    <div class="admin-section-heading"><div><h2>Isi album</h2><p>Tarik foto untuk mengubah urutan. Tombol naik dan turun juga tersedia untuk keyboard.</p></div></div>
    @if($items->isNotEmpty())
        <form id="gallery-reorder-form" method="POST" action="{{ route('admin.gallery.reorder', $gallery->id) }}">@csrf<div data-gallery-order-inputs>@foreach($items as $item)<input type="hidden" name="order[]" value="{{ $item->id }}">@endforeach</div><button class="button button--primary" type="submit">Simpan urutan</button></form>
        <form id="gallery-bulk-delete" class="admin-gallery-bulk-bar" method="POST" action="{{ route('admin.gallery.items.destroy-selected', $gallery->id) }}" data-confirm="Hapus item yang dipilih dari album? Berkas foto tetap ada di Pustaka Media.">@csrf @method('DELETE')<span>Pilih satu atau beberapa item di daftar, lalu</span><button class="button button--danger button--small" type="submit">Hapus yang dipilih</button></form>
        <ol class="admin-gallery-item-list" data-gallery-sort-list aria-label="Urutan isi album">
            @foreach($items as $item)
                <li class="admin-gallery-item" data-gallery-sort-item="{{ $item->id }}" draggable="true">
                    <label class="admin-gallery-select"><input type="checkbox" name="selected[]" value="{{ $item->id }}" form="gallery-bulk-delete" aria-label="Pilih {{ $item->caption ?: ($item->type->value === 'photo' ? 'foto' : 'video') }}"></label>
                    <div class="admin-gallery-preview">
                        @if($item->type->value === 'photo' && $item->media)<img src="{{ $item->media->url('thumbnail') }}" alt="{{ $item->media->alt_text }}" loading="lazy" width="160" height="120">
                        @elseif($item->youtube_id)<img src="https://i.ytimg.com/vi/{{ $item->youtube_id }}/mqdefault.jpg" alt="" loading="lazy" width="160" height="120"><span class="admin-badge">Video</span>
                        @else<div class="admin-gallery-video-fallback">Video YouTube</div>@endif
                    </div>
                    <div class="admin-gallery-item-info"><span class="admin-badge">{{ $item->type->value === 'photo' ? 'Foto' : 'Video' }}</span>@if($gallery->cover_media_id === $item->media_id && $item->media_id)<span class="admin-badge admin-badge--published">Sampul album</span>@endif<strong>{{ $item->caption ?: ($item->media?->original_name ?? $item->video_url) }}</strong><small>Urutan {{ $item->sort_order }}</small></div>
                    <div class="admin-gallery-item-actions">
                        <button class="button button--ghost button--small" type="button" data-gallery-move="up" aria-label="Pindahkan ke atas">Naik</button>
                        <button class="button button--ghost button--small" type="button" data-gallery-move="down" aria-label="Pindahkan ke bawah">Turun</button>
                        @if($item->type->value === 'photo' && $item->media_id && $gallery->cover_media_id !== $item->media_id)<form method="POST" action="{{ route('admin.gallery.cover', [$gallery->id, $item->id]) }}">@csrf<button class="button button--secondary button--small" type="submit">Jadikan sampul</button></form>@endif
                        <details><summary class="button button--secondary button--small">Ubah keterangan</summary><form method="POST" action="{{ route('admin.gallery.items.update', [$gallery->id, $item->id]) }}" class="admin-gallery-item-edit">@csrf @method('PATCH')<label>Keterangan<input name="caption" value="{{ $item->caption }}" maxlength="500"></label><label>Urutan<input name="sort_order" type="number" min="1" value="{{ $item->sort_order }}" required></label><button class="button button--primary button--small" type="submit">Simpan</button></form></details>
                        <form method="POST" action="{{ route('admin.gallery.items.destroy', [$gallery->id, $item->id]) }}" data-confirm="Hapus item ini dari album? Berkas foto tetap di Pustaka Media.">@csrf @method('DELETE')<button class="button button--danger button--small" type="submit">Hapus</button></form>
                    </div>
                </li>
            @endforeach
        </ol>
    @else
        <div class="admin-empty"><span aria-hidden="true">✦</span><h3>Album ini belum memiliki foto atau video</h3><p>Pilih beberapa foto dari Pustaka Media atau tambahkan tautan video YouTube.</p></div>
    @endif
</section>
@endsection
