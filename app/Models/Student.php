<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasTranslations;

class Student extends Model
{
    use HasTranslations;

    protected function casts(): array
    {
        return ['translations' => 'array'];
    }

    protected $fillable = [
        'translations',
        'category',
        'name',
        'card_photo',
        'profile_photo',
        'short_description',
        'profile_description',
    ];
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
