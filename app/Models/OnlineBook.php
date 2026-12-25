<?php

namespace App\Models;

use App\Traits\HasTranslations;
use Database\Factories\OnlineBookFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OnlineBook extends Model
{
    /** @use HasFactory<OnlineBookFactory> */
    use HasFactory;

    use HasTranslations;

    protected $fillable = [
        'title', 'authors', 'description', 'cover_image', 'store_name',
        'book_url', 'translations', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'translations' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
