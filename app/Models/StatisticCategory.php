<?php

namespace App\Models;

use App\HasUniqueSlug;
use App\StatisticChartType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StatisticCategory extends Model
{
    use HasUniqueSlug;

    protected $fillable = ['name', 'slug', 'chart_type', 'description', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return [
            'chart_type' => StatisticChartType::class,
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(StatisticItem::class)->orderBy('sort_order');
    }
}
