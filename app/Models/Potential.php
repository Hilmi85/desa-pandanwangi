<?php

namespace App\Models;

use App\ContentStatus;
use App\HasUniqueSlug;
use App\PotentialType;
use App\RestrictsForceDeleteToSuperAdmin;
use App\TracksSessionViews;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Potential extends Model
{
    use HasUniqueSlug;
    use RestrictsForceDeleteToSuperAdmin;
    use SoftDeletes;
    use TracksSessionViews;

    protected $fillable = [
        'type', 'name', 'slug', 'description', 'category_id', 'price_min', 'price_max',
        'price_note', 'address', 'lat', 'lng', 'owner_name', 'whatsapp', 'phone',
        'instagram_url', 'website_url', 'opening_hours', 'ticket_info', 'cover_media_id',
        'status', 'published_at', 'is_featured', 'views_count', 'meta_title', 'meta_description',
    ];

    protected function casts(): array
    {
        return [
            'type' => PotentialType::class,
            'price_min' => 'decimal:2',
            'price_max' => 'decimal:2',
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
            'opening_hours' => 'array',
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'views_count' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function coverMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(PotentialImage::class)->orderBy('sort_order');
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('status', ContentStatus::Published->value);
    }
}
