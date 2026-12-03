<?php

namespace App\Http\Controllers\Admin;

use App\Admin\AuditTrail;
use App\Http\Controllers\Controller;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Models\Media;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminGalleryController extends Controller
{
    public function show(int $galleryId): View
    {
        $gallery = Gallery::query()->findOrFail($galleryId);
        $items = $gallery->items()->with('media')->get();
        foreach ($items as $item) {
            if ($item->type->value === 'video') {
                $item->setAttribute('youtube_id', $this->youtubeVideoId((string) $item->video_url));
            }
        }
        $usedMediaIds = $items->filter(fn (GalleryItem $item): bool => $item->type->value === 'photo')->pluck('media_id')->filter()->all();
        $availableMedia = Media::query()
            ->where('mime_type', 'like', 'image/%')
            ->when($usedMediaIds !== [], fn ($query) => $query->whereNotIn('id', $usedMediaIds))
            ->latest()->limit(200)->get();

        return view('admin.gallery', [
            'gallery' => $gallery,
            'items' => $items,
            'availableMedia' => $availableMedia,
        ]);
    }

    public function storePhotos(Request $request, int $galleryId): RedirectResponse
    {
        $gallery = Gallery::query()->findOrFail($galleryId);
        $data = $request->validate([
            'media_ids' => ['required', 'array', 'min:1', 'max:100'],
            'media_ids.*' => [
                'required', 'integer', 'distinct',
                Rule::exists('media', 'id')->where(fn ($query) => $query->where('mime_type', 'like', 'image/%')),
            ],
            'captions' => ['nullable', 'array'],
            'captions.*' => ['nullable', 'string', 'max:500'],
        ], [
            'media_ids.required' => 'Pilih sekurangnya satu foto dari Pustaka Media.',
            'media_ids.max' => 'Tambahkan maksimal 100 foto dalam satu kali proses.',
            'media_ids.*.exists' => 'Foto harus berasal dari Pustaka Media dan berupa gambar.',
        ]);

        $mediaIds = array_map('intval', $data['media_ids']);
        if ($gallery->items()->whereIn('media_id', $mediaIds)->exists()) {
            throw ValidationException::withMessages(['media_ids' => 'Satu atau beberapa foto sudah ada di album ini.']);
        }

        DB::transaction(function () use ($gallery, $data, $mediaIds): void {
            $sortOrder = (int) $gallery->items()->max('sort_order');
            $media = Media::query()->whereIn('id', $mediaIds)->get()->keyBy('id');
            foreach ($mediaIds as $mediaId) {
                $item = $gallery->items()->create([
                    'type' => 'photo',
                    'media_id' => $mediaId,
                    'caption' => trim((string) ($data['captions'][$mediaId] ?? '')) ?: null,
                    'sort_order' => ++$sortOrder,
                ]);
                app(AuditTrail::class)->record('create', $item, 'Menambahkan foto ke album '.$gallery->title, null, [
                    'media_id' => $mediaId,
                    'media_name' => $media->get($mediaId)?->original_name,
                    'caption' => $item->caption,
                ]);
            }
        });

        return back()->with('status', 'Foto berhasil ditambahkan ke album.');
    }

    public function storeVideo(Request $request, int $galleryId): RedirectResponse
    {
        $gallery = Gallery::query()->findOrFail($galleryId);
        $data = $request->validate([
            'video_url' => ['required', 'url', 'max:2048'],
            'caption' => ['nullable', 'string', 'max:500'],
        ], [
            'video_url.required' => 'Tempel tautan video YouTube.',
            'video_url.url' => 'Masukkan alamat tautan YouTube yang benar.',
        ], ['video_url' => 'Tautan YouTube']);
        abort_if($this->youtubeVideoId($data['video_url']) === null, 422, 'Tautan harus berasal dari YouTube dan berisi video yang valid.');

        $item = $gallery->items()->create([
            'type' => 'video',
            'video_url' => $data['video_url'],
            'caption' => $data['caption'] ?? null,
            'sort_order' => (int) $gallery->items()->max('sort_order') + 1,
        ]);
        app(AuditTrail::class)->record('create', $item, 'Menambahkan video ke album '.$gallery->title, null, $item->getAttributes());

        return back()->with('status', 'Video berhasil ditambahkan ke album.');
    }

    public function updateItem(Request $request, int $galleryId, int $galleryItemId): RedirectResponse
    {
        $gallery = Gallery::query()->findOrFail($galleryId);
        $item = $gallery->items()->findOrFail($galleryItemId);
        $data = $request->validate([
            'caption' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['required', 'integer', 'min:1'],
        ], [
            'caption.max' => 'Keterangan maksimal 500 karakter.',
            'sort_order.required' => 'Urutan tampil wajib diisi.',
            'sort_order.integer' => 'Urutan tampil harus berupa angka bulat.',
            'sort_order.min' => 'Urutan tampil harus lebih besar dari nol.',
        ]);
        $oldValues = $item->only(['caption', 'sort_order']);
        $item->fill($data)->save();
        app(AuditTrail::class)->record('update', $item, 'Mengubah foto/video di album '.$gallery->title, $oldValues, $item->only(['caption', 'sort_order']));

        return back()->with('status', 'Keterangan dan urutan berhasil diperbarui.');
    }

    public function reorder(Request $request, int $galleryId): RedirectResponse
    {
        $gallery = Gallery::query()->findOrFail($galleryId);
        $data = $request->validate([
            'order' => ['required', 'array', 'min:1'],
            'order.*' => ['required', 'integer', 'distinct'],
        ], [
            'order.required' => 'Daftar urutan album tidak ditemukan. Muat ulang halaman.',
            'order.*.distinct' => 'Urutan album berisi foto yang sama lebih dari sekali.',
        ]);
        $items = $gallery->items()->whereIn('id', $data['order'])->get()->keyBy('id');
        abort_unless($items->count() === count($data['order']) && $items->count() === $gallery->items()->count(), 422, 'Daftar foto berubah. Muat ulang halaman sebelum mengurutkan.');

        DB::transaction(function () use ($data, $items): void {
            foreach ($data['order'] as $index => $id) {
                $items->get((int) $id)->forceFill(['sort_order' => $index + 1])->save();
            }
        });
        app(AuditTrail::class)->record('reorder', $gallery, 'Mengurutkan foto dan video album '.$gallery->title);

        return back()->with('status', 'Urutan album berhasil disimpan.');
    }

    public function setCover(int $galleryId, int $galleryItemId): RedirectResponse
    {
        $gallery = Gallery::query()->findOrFail($galleryId);
        $item = $gallery->items()->where('type', 'photo')->with('media')->findOrFail($galleryItemId);
        abort_if($item->media === null, 422, 'Foto ini tidak tersedia untuk dijadikan sampul.');
        $oldMediaId = $gallery->cover_media_id;
        $gallery->forceFill(['cover_media_id' => $item->media_id])->save();
        app(AuditTrail::class)->record('update', $gallery, 'Mengganti sampul album '.$gallery->title, ['cover_media_id' => $oldMediaId], ['cover_media_id' => $item->media_id]);

        return back()->with('status', 'Foto sampul album berhasil diperbarui.');
    }

    public function destroyItem(int $galleryId, int $galleryItemId): RedirectResponse
    {
        $gallery = Gallery::query()->findOrFail($galleryId);
        $item = $gallery->items()->findOrFail($galleryItemId);
        if ($gallery->cover_media_id !== null && $item->media_id === $gallery->cover_media_id) {
            $gallery->forceFill(['cover_media_id' => null])->save();
        }
        $oldValues = $item->getAttributes();
        $item->delete();
        app(AuditTrail::class)->record('delete', $item, 'Menghapus isi album '.$gallery->title, $oldValues);

        return back()->with('status', 'Foto atau video berhasil dihapus dari album. Berkas foto tetap tersimpan di Pustaka Media.');
    }

    public function destroySelected(Request $request, int $galleryId): RedirectResponse
    {
        $gallery = Gallery::query()->findOrFail($galleryId);
        $data = $request->validate([
            'selected' => ['required', 'array', 'min:1'],
            'selected.*' => ['required', 'integer', 'distinct'],
        ], ['selected.required' => 'Pilih foto atau video yang akan dihapus.']);
        $items = $gallery->items()->whereIn('id', $data['selected'])->get();
        abort_unless($items->count() === count($data['selected']), 422, 'Satu atau beberapa foto/video tidak ditemukan di album ini.');

        DB::transaction(function () use ($gallery, $items): void {
            if ($gallery->cover_media_id !== null && $items->contains(fn (GalleryItem $item): bool => (int) $item->media_id === (int) $gallery->cover_media_id)) {
                $gallery->forceFill(['cover_media_id' => null])->save();
            }
            foreach ($items as $item) {
                $oldValues = $item->getAttributes();
                $item->delete();
                app(AuditTrail::class)->record('delete', $item, 'Menghapus isi album '.$gallery->title, $oldValues);
            }
        });

        return back()->with('status', count($data['selected']).' foto/video dihapus dari album. Berkas foto tetap tersimpan di Pustaka Media.');
    }

    private function youtubeVideoId(string $url): ?string
    {
        $parts = parse_url($url);
        if (! is_array($parts)) {
            return null;
        }

        $host = strtolower($parts['host'] ?? '');
        if (($parts['scheme'] ?? '') !== 'https' || ! in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be'], true)) {
            return null;
        }

        parse_str($parts['query'] ?? '', $query);
        if ($host === 'youtu.be') {
            $videoId = trim($parts['path'] ?? '', '/');
        } elseif (filled($query['v'] ?? null)) {
            $videoId = $query['v'];
        } elseif (preg_match('#/(?:embed|shorts)/([A-Za-z0-9_-]{11})#', $parts['path'] ?? '', $matches) === 1) {
            $videoId = $matches[1];
        } else {
            $videoId = '';
        }

        return is_string($videoId) && preg_match('/^[A-Za-z0-9_-]{11}$/', $videoId) === 1 ? $videoId : null;
    }
}
