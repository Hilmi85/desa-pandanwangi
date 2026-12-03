<?php

namespace App\Models;

use App\BudgetYearStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BudgetYear extends Model
{
    protected $fillable = ['year', 'title', 'status', 'notes', 'published_at'];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'status' => BudgetYearStatus::class,
            'published_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(BudgetItem::class)->orderBy('sort_order');
    }
}
