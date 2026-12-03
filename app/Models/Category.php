<?php

namespace App\Models;

use App\CategoryType;
use App\HasUniqueSlug;
use BackedEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasUniqueSlug;

    protected $fillable = ['type', 'name', 'slug', 'description', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return [
            'type' => CategoryType::class,
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected function slugUniquenessScope(): array
    {
        $type = $this->getAttribute('type');

        return ['type' => $type instanceof BackedEnum ? $type->value : $type];
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function galleries(): HasMany
    {
        return $this->hasMany(Gallery::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function potentials(): HasMany
    {
        return $this->hasMany(Potential::class);
    }

    public function isInUse(): bool
    {
        return $this->posts()->exists()
            || $this->galleries()->exists()
            || $this->documents()->exists()
            || $this->services()->exists()
            || $this->potentials()->exists();
    }
}
