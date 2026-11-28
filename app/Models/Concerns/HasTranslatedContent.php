<?php

namespace App\Models\Concerns;

use App\Support\Html;
use App\Support\Locale;
use Spatie\Translatable\HasTranslations;

/**
 * Inhalte je Sprache ({"de": …, "en": …, "sq": …}) mit Rückfall auf Deutsch.
 *
 * - Modelle nennen die Felder in $translatable, HTML-Felder zusätzlich in $translatableHtml (werden bereinigt).
 * - Leere Übersetzungen (auch „<p></p>“) werden nicht gespeichert – so greift der deutsche Rückfall.
 */
trait HasTranslatedContent
{
    use HasTranslations {
        setTranslation as protected setTranslationRaw;
        getTranslation as protected getTranslationRaw;
    }

    /** @param  mixed  $value */
    public function setTranslation(string $key, string $locale, $value): self
    {
        if ($this->isTranslatableHtml($key)) {
            $value = Html::clean($value);
        }
        if (is_string($value) && self::isBlank($value)) {
            $value = null;
        }
        if ($value === null && $locale !== Locale::DEFAULT) {
            return $this->forgetTranslation($key, $locale);
        }

        return $this->setTranslationRaw($key, $locale, $value);
    }

    public function getTranslation(string $key, string $locale, bool $useFallbackLocale = true): mixed
    {
        $value = $this->getTranslationRaw($key, $locale, $useFallbackLocale);

        // Auch beim Lesen bereinigen – schützt vor Inhalten, die per Roh-SQL in die DB gelangt sind.
        return $this->isTranslatableHtml($key) && $value !== null ? Html::clean($value) : $value;
    }

    /** Deutscher Text (Quelle für Slugs, Suche im Import usw.). */
    public function german(string $key): ?string
    {
        $value = $this->getTranslation($key, Locale::DEFAULT, false);

        return $value === '' ? null : $value;
    }

    private function isTranslatableHtml(string $key): bool
    {
        return in_array($key, $this->translatableHtml ?? [], true);
    }

    private static function isBlank(string $value): bool
    {
        return trim(strip_tags(str_replace('&nbsp;', ' ', $value), '<img><iframe><video>')) === '';
    }
}
