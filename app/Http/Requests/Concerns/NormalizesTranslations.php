<?php

namespace App\Http\Requests\Concerns;

use App\Support\TranslatedRules;

/**
 * Übersetzte Felder kommen als title[de|en|sq]; ein einfacher String wird als Deutsch übernommen.
 */
trait NormalizesTranslations
{
    /** @return list<string> */
    abstract protected function translatedFields(): array;

    protected function prepareForValidation(): void
    {
        $this->merge(TranslatedRules::normalize($this->all(), $this->translatedFields()));
    }
}
