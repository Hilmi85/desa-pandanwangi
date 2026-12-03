<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyVisit extends Model
{
    protected $fillable = ['date', 'visits_count', 'unique_visitors_count'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'visits_count' => 'integer',
            'unique_visitors_count' => 'integer',
        ];
    }
}
