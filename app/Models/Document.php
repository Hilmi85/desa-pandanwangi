<?php

namespace App\Models;

use App\ContentStatus;
use App\HasUniqueSlug;
use App\RestrictsForceDeleteToSuperAdmin;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use HasUniqueSlug;
    use RestrictsForceDeleteToSuperAdmin;
    use SoftDeletes;

    protected $fillable = [
        'title', 'slug', 'description', 'category_id', 'document_number', 'year',
        'file_media_id', 'is_public', 'status', 'download_count', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'is_public' => 'boolean',
            'status' => ContentStatus::class,
            'download_count' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function fileMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'file_media_id');
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('status', ContentStatus::Published->value)
            ->where('is_public', true);
    }
}
