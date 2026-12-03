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
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends Model
{
    use HasUniqueSlug;
    use RestrictsForceDeleteToSuperAdmin;
    use SoftDeletes;
    use TracksSessionViews;

    protected $fillable = [
        'name', 'slug', 'short_description', 'description', 'category_id', 'icon',
        'estimated_time', 'cost_info', 'form_media_id', 'whatsapp_template', 'status',
        'published_at', 'sort_order', 'views_count',
    ];

    protected function casts(): array
    {
        return [
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
            'sort_order' => 'integer',
            'views_count' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function formMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'form_media_id');
    }

    public function requirements(): HasMany
    {
        return $this->hasMany(ServiceRequirement::class)->orderBy('sort_order');
    }

    public function steps(): HasMany
    {
        return $this->hasMany(ServiceStep::class)->orderBy('step_number');
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('status', ContentStatus::Published->value);
    }
}
