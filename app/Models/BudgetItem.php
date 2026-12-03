<?php

namespace App\Models;

use App\BudgetItemType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BudgetItem extends Model
{
    protected $fillable = [
        'budget_year_id', 'type', 'parent_id', 'code', 'name',
        'budget_amount', 'realization_amount', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'type' => BudgetItemType::class,
            'budget_amount' => 'decimal:2',
            'realization_amount' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    public function budgetYear(): BelongsTo
    {
        return $this->belongsTo(BudgetYear::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }
}
