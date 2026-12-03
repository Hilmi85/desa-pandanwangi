<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageVisit extends Model
{
    protected $fillable = ['date', 'path', 'content_type', 'content_id', 'visits_count'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'content_id' => 'integer',
            'visits_count' => 'integer',
        ];
    }
}
