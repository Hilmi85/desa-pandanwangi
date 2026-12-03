<?php

namespace App\Models;

use App\SafePublicUrl;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Routing\Exceptions\UrlGenerationException;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

class MenuItem extends Model
{
    protected $fillable = [
        'parent_id', 'label', 'url', 'route_name', 'target',
        'sort_order', 'is_active', 'location',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(static function (MenuItem $item): void {
            $hasUrl = filled($item->url);
            $hasRoute = filled($item->route_name);

            if ($hasUrl === $hasRoute) {
                throw ValidationException::withMessages([
                    'url' => 'Isi tepat satu tujuan menu: URL atau nama route.',
                ]);
            }

            if ($item->exists && $item->children()->exists()) {
                if ($item->parent_id !== null) {
                    throw ValidationException::withMessages([
                        'parent_id' => 'Menu yang memiliki submenu tidak dapat dipindahkan ke dalam menu lain.',
                    ]);
                }
                if ($item->isDirty('location')) {
                    throw ValidationException::withMessages([
                        'location' => 'Pindahkan submenu terlebih dahulu sebelum mengubah lokasi menu induk.',
                    ]);
                }
            }

            if ($item->parent_id !== null) {
                $parent = self::query()->find($item->parent_id);
                if (! $parent || $parent->is($item) || $parent->parent_id !== null || $parent->location !== $item->location) {
                    throw ValidationException::withMessages([
                        'parent_id' => 'Submenu harus berada di bawah menu utama pada lokasi yang sama.',
                    ]);
                }
            }
        });
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function publicUrl(): string
    {
        if (filled($this->url)) {
            return SafePublicUrl::normalize((string) $this->url);
        }

        if (! filled($this->route_name) || ! Route::has($this->route_name)) {
            return '#';
        }

        try {
            return route($this->route_name);
        } catch (UrlGenerationException) {
            return '#';
        }
    }
}
