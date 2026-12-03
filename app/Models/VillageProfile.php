<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VillageProfile extends Model
{
    protected $fillable = [
        'singleton_key', 'history', 'vision', 'mission', 'area_size_ha',
        'boundary_north', 'boundary_south', 'boundary_east', 'boundary_west',
        'altitude', 'climate_notes', 'geography_description',
        'demography_description', 'boundary_map_media_id',
    ];

    protected function casts(): array
    {
        return [
            'area_size_ha' => 'decimal:2',
            'altitude' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(static function (VillageProfile $profile): void {
            $profile->singleton_key = 'main';
        });
    }

    public function boundaryMapMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'boundary_map_media_id');
    }
}
