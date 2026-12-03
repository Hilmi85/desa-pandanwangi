<?php

namespace App\Models;

use App\HasUniqueSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Hamlet extends Model
{
    use HasUniqueSlug;

    protected $fillable = [
        'name', 'slug', 'head_name', 'rt_count', 'rw_count', 'description', 'cover_media_id',
    ];

    protected function casts(): array
    {
        return [
            'rt_count' => 'integer',
            'rw_count' => 'integer',
        ];
    }

    public function coverMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }
}
