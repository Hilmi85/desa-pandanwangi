<?php

namespace App\Models;

use App\ContentStatus;
use App\HasUniqueSlug;
use App\RestrictsForceDeleteToSuperAdmin;
use App\TracksSessionViews;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Event extends Model
{
    use HasUniqueSlug;
    use RestrictsForceDeleteToSuperAdmin;
    use SoftDeletes;
    use TracksSessionViews;

    protected $fillable = [
        'title', 'slug', 'description', 'location_name', 'location_lat', 'location_lng',
        'start_at', 'end_at', 'is_all_day', 'thumbnail_media_id', 'status', 'published_at',
        'organizer', 'contact_person', 'views_count', 'meta_title', 'meta_description', 'author_id',
    ];

    protected function casts(): array
    {
        return [
            'location_lat' => 'decimal:7',
            'location_lng' => 'decimal:7',
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'is_all_day' => 'boolean',
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
            'views_count' => 'integer',
        ];
    }

    public function thumbnail(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'thumbnail_media_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function displayStatus(): string
    {
        if (now()->lt($this->start_at)) {
            return 'akan datang';
        }

        if (($this->end_at !== null && now()->lte($this->end_at))
            || ($this->end_at === null && $this->start_at->isToday())) {
            return 'berlangsung';
        }

        return 'selesai';
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('status', ContentStatus::Published->value);
    }
}
