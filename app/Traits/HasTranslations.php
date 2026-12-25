<?php

namespace App\Traits;

trait HasTranslations
{
    public function translated(string $field): mixed
    {
        $locale = app()->getLocale();

        if ($locale === 'en') {
            return $this->getAttribute($field);
        }

        $translation = $this->translations[$locale][$field] ?? null;

        return filled($translation)
            ? $translation
            : $this->getAttribute($field);
    }
}