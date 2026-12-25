<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasTranslations;

class Education extends Model
{
    use HasTranslations;
    protected $fillable = [
        'level',
        'institution',
        'speciality',
        'start_year',
        'end_year',
        'description',
        'translations',
    ];
    protected function casts(): array
    {
        return [
            'translations' => 'array',
        ];
    }
}
