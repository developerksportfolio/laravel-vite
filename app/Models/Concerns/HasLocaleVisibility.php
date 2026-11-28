<?php

namespace App\Models\Concerns;

use App\Support\Locale;
use Illuminate\Database\Eloquent\Builder;

/**
 * Sichtbarkeit je Sprache: Spalte „locales“ (JSON-Liste). Deutsch ist immer enthalten.
 */
trait HasLocaleVisibility
{
    public function initializeHasLocaleVisibility(): void
    {
        $this->mergeCasts(['locales' => 'array']);
        if (! array_key_exists('locales', $this->attributes)) {
            $this->attributes['locales'] = json_encode(Locale::SUPPORTED);
        }
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeVisibleIn(Builder $query, ?string $locale = null): Builder
    {
        $locale ??= app()->getLocale();

        return $locale === Locale::DEFAULT ? $query : $query->whereJsonContains('locales', $locale);
    }

    public function isVisibleIn(string $locale): bool
    {
        return $locale === Locale::DEFAULT || in_array($locale, $this->visibleLocales(), true);
    }

    /** @return list<string> */
    public function visibleLocales(): array
    {
        $locales = $this->getAttribute('locales');

        return array_values(array_unique([Locale::DEFAULT, ...(is_array($locales) ? array_intersect($locales, Locale::SUPPORTED) : [])]));
    }

    /** @param  mixed  $value */
    public function setLocalesAttribute($value): void
    {
        $value = is_array($value) ? array_values(array_unique([Locale::DEFAULT, ...array_intersect($value, Locale::SUPPORTED)])) : [Locale::DEFAULT];
        $this->attributes['locales'] = json_encode($value);
    }
}
