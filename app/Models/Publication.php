<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Attributes\Scope;

class Publication extends Model
{
    use HasTranslations;

    protected function casts(): array
    {
        return ['translations' => 'array'];
    }

    protected $fillable = [
        'translations',
        'category',
        'title',
        'abstract',
        'authors',
        'source',
        'year',
        'academic_year',
        'pages',
        'doi',
        'language',
        'pdf_file',
        'word_file',
        'translation_file',
        'indexed_database',
        'citation',
        'citation_format',
    ];

    #[Scope]
    protected function search(Builder $query, string $term): void
    {
        if ($term !== '') {
            $pattern = '%' . $term . '%';
            $query->where(function (Builder $query) use ($pattern) {
                $query->where('title', 'like', $pattern)
                    ->orWhere('authors', 'like', $pattern)
                    ->orWhere('source', 'like', $pattern)
                    ->orWhere('translations->uz->title', 'like', $pattern);
            });
        }
    }
}
