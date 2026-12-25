<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasTranslations;

class Profile extends Model
{
    use HasTranslations;

    protected function casts(): array
    {
        return ['translations' => 'array'];
    }

    protected $fillable = [
        'translations',
        'name',
        'position',
        'phone',
        'photo',
        'student_email',
        'research_email',
        'university_email',
        'short_intro',
    ];
}
