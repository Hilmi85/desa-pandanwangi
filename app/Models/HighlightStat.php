<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HighlightStat extends Model
{
    protected $fillable = ['label', 'value', 'unit', 'icon', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
