<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Media extends Model
{
    protected $fillable = [
        'original_name', 'file_name', 'path', 'disk', 'mime_type', 'extension',
        'size_bytes', 'width', 'height', 'alt_text', 'variants', 'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'variants' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(static function (Media $media): void {
            $extension = strtolower(ltrim((string) $media->extension, '.'));
            $imageExtensions = config('desa.media.image_extensions', []);
            $documentExtensions = config('desa.media.document_extensions', []);
            $isImage = in_array($extension, $imageExtensions, true);
            $maxBytes = $isImage
                ? config('desa.media.max_image_bytes')
                : config('desa.media.max_document_bytes');
            $allowedExtensions = array_merge($imageExtensions, $documentExtensions);
            $allowedMimeTypes = config("desa.media.mime_types.{$extension}", []);

            if (! in_array($extension, $allowedExtensions, true)) {
                throw ValidationException::withMessages([
                    'extension' => 'Jenis berkas tidak diizinkan.',
                ]);
            }

            if ((int) $media->size_bytes <= 0 || (int) $media->size_bytes > $maxBytes) {
                throw ValidationException::withMessages([
                    'size_bytes' => $isImage
                        ? 'Ukuran gambar harus lebih dari 0 dan maksimal 5 MB.'
                        : 'Ukuran dokumen harus lebih dari 0 dan maksimal 10 MB.',
                ]);
            }

            if (! in_array(strtolower((string) $media->mime_type), $allowedMimeTypes, true)) {
                throw ValidationException::withMessages([
                    'mime_type' => 'Tipe MIME berkas tidak sesuai dengan ekstensi yang diizinkan.',
                ]);
            }

            $media->extension = $extension;

            if (! $media->exists) {
                $media->file_name = self::randomFileName($extension);
                $media->path = 'media/'.$media->file_name;
            }
        });

        static::deleting(static function (Media $media): void {
            if ($media->isInUse()) {
                throw ValidationException::withMessages([
                    'media' => 'Berkas ini masih dipakai oleh konten atau pengaturan situs.',
                ]);
            }
        });
    }

    public function isInUse(): bool
    {
        $references = [
            ['users', 'avatar_media_id'],
            ['site_settings', 'value', ['logo_media_id', 'favicon_media_id', 'og_image_media_id', 'head_photo_media_id']],
            ['banners', 'media_id'],
            ['village_profiles', 'boundary_map_media_id'],
            ['village_officials', 'photo_media_id'],
            ['hamlets', 'cover_media_id'],
            ['posts', 'thumbnail_media_id'],
            ['events', 'thumbnail_media_id'],
            ['galleries', 'cover_media_id'],
            ['gallery_items', 'media_id'],
            ['documents', 'file_media_id'],
            ['services', 'form_media_id'],
            ['potentials', 'cover_media_id'],
            ['potential_images', 'media_id'],
        ];

        foreach ($references as $reference) {
            [$table, $column] = $reference;
            $query = DB::table($table)->where($column, $this->getKey());

            if (isset($reference[2])) {
                $query->whereIn('key', $reference[2]);
            }

            if ($query->exists()) {
                return true;
            }
        }

        return false;
    }

    public static function randomFileName(string $extension): string
    {
        return Str::uuid().'.'.strtolower(ltrim($extension, '.'));
    }

    public function url(?string $variant = null): string
    {
        $path = $variant ? data_get($this->variants, $variant) : null;
        $path = is_string($path) && $path !== '' ? $path : $this->path;

        if (Str::startsWith($path, ['https://', 'http://'])) {
            return $path;
        }

        return Storage::disk($this->disk)->url($path);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function banners(): HasMany
    {
        return $this->hasMany(Banner::class);
    }

    public function postsAsThumbnail(): HasMany
    {
        return $this->hasMany(Post::class, 'thumbnail_media_id');
    }

    public function eventsAsThumbnail(): HasMany
    {
        return $this->hasMany(Event::class, 'thumbnail_media_id');
    }

    public function galleryItems(): HasMany
    {
        return $this->hasMany(GalleryItem::class);
    }

    public function documentsAsFile(): HasMany
    {
        return $this->hasMany(Document::class, 'file_media_id');
    }

    public function potentialImages(): HasMany
    {
        return $this->hasMany(PotentialImage::class);
    }

    public function usersAsAvatar(): HasMany
    {
        return $this->hasMany(User::class, 'avatar_media_id');
    }

    public function villageProfilesAsBoundaryMap(): HasMany
    {
        return $this->hasMany(VillageProfile::class, 'boundary_map_media_id');
    }

    public function villageOfficialsAsPhoto(): HasMany
    {
        return $this->hasMany(VillageOfficial::class, 'photo_media_id');
    }

    public function hamletsAsCover(): HasMany
    {
        return $this->hasMany(Hamlet::class, 'cover_media_id');
    }

    public function galleriesAsCover(): HasMany
    {
        return $this->hasMany(Gallery::class, 'cover_media_id');
    }

    public function servicesAsForm(): HasMany
    {
        return $this->hasMany(Service::class, 'form_media_id');
    }

    public function potentialsAsCover(): HasMany
    {
        return $this->hasMany(Potential::class, 'cover_media_id');
    }
}
