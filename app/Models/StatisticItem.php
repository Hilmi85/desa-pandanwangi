<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StatisticItem extends Model
{
    protected $fillable = ['statistic_category_id', 'year', 'label', 'value', 'sort_order'];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'value' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(StatisticCategory::class, 'statistic_category_id');
    }
}
