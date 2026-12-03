<?php

namespace App\Models;

use App\GalleryItemType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class GalleryItem extends Model
{
    protected $fillable = [
        'gallery_id', 'type', 'media_id', 'video_url', 'caption', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'type' => GalleryItemType::class,
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(static function (GalleryItem $item): void {
            $hasMedia = $item->media_id !== null;
            $hasVideoUrl = $item->video_url !== null;
            $type = $item->getAttribute('type');
            $isPhoto = $type === GalleryItemType::Photo;

            if ($hasMedia === $hasVideoUrl || $isPhoto !== $hasMedia) {
                throw ValidationException::withMessages([
                    'media_id' => 'Pilih tepat satu sumber galeri: media foto atau URL video.',
                ]);
            }
        });
    }

    public function gallery(): BelongsTo
    {
        return $this->belongsTo(Gallery::class);
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }
}
