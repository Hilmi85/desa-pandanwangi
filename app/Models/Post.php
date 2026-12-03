<?php

namespace App\Models;

use App\ContentStatus;
use App\HasUniqueSlug;
use App\PostType;
use App\RestrictsForceDeleteToSuperAdmin;
use App\TracksSessionViews;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Post extends Model
{
    use HasUniqueSlug;
    use RestrictsForceDeleteToSuperAdmin;
    use SoftDeletes;
    use TracksSessionViews;

    protected $fillable = [
        'type', 'title', 'slug', 'excerpt', 'content', 'category_id', 'thumbnail_media_id',
        'status', 'published_at', 'is_featured', 'is_pinned', 'expired_at',
        'views_count', 'meta_title', 'meta_description', 'author_id',
    ];

    protected function casts(): array
    {
        return [
            'type' => PostType::class,
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
            'expired_at' => 'datetime',
            'is_featured' => 'boolean',
            'is_pinned' => 'boolean',
            'views_count' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function thumbnail(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'thumbnail_media_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'post_tag')->withTimestamps();
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('status', ContentStatus::Published->value);
    }

    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->published()->where(function (Builder $query): void {
            $query->where('type', '!=', PostType::Announcement->value)
                ->orWhereNull('expired_at')
                ->orWhere('expired_at', '>=', now());
        });
    }
}
