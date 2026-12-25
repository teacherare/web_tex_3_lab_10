<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasTranslations;

class Other extends Model
{
    use HasTranslations;

    protected $fillable = [
        'translations',
        'category',
        'title',
        'event_date',
        'image',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'translations' => 'array',
            'event_date' => 'date',
        ];
    }
}
