<?php

namespace App\Models;

use App\ContentStatus;
use App\HasUniqueSlug;
use App\RestrictsForceDeleteToSuperAdmin;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Page extends Model
{
    use HasUniqueSlug;
    use RestrictsForceDeleteToSuperAdmin;
    use SoftDeletes;

    protected $fillable = [
        'title', 'slug', 'content', 'status', 'published_at', 'meta_title', 'meta_description', 'show_in_menu', 'author_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
            'show_in_menu' => 'boolean',
        ];
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('status', ContentStatus::Published->value);
    }
}
