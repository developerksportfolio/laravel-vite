<?php

namespace App\Support;

use Illuminate\Validation\Rule;

/**
 * Validierung übersetzter Formularfelder: title[de], title[en], title[sq]. Deutsch wie bisher, EN/SQ optional.
 */
final class TranslatedRules
{
    /**
     * @param  array<int, mixed>  $germanRules  Regeln wie bisher für das einsprachige Feld
     * @return array<string, mixed>
     */
    public static function for(string $field, array $germanRules): array
    {
        $required = in_array('required', $germanRules, true);
        // Für EN/SQ: nicht Pflicht, keine Regel-Objekte (z. B. unique gilt nur für Deutsch).
        $other = array_values(array_filter(
            array_map(fn ($r) => $r === 'required' ? 'nullable' : $r, $germanRules),
            fn ($r) => is_string($r),
        ));
        if (! in_array('nullable', $other, true)) {
            array_unshift($other, 'nullable');
        }

        $rules = [$field => [$required ? 'required' : 'nullable', 'array']];
        foreach (Locale::SUPPORTED as $locale) {
            $rules["{$field}.{$locale}"] = $locale === Locale::DEFAULT ? $germanRules : $other;
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(string $field, string $label): array
    {
        $attributes = [$field => $label];
        foreach (Locale::SUPPORTED as $locale) {
            $attributes["{$field}.{$locale}"] = $label.' ('.strtoupper($locale).')';
        }

        return $attributes;
    }

    /**
     * @return array<string, mixed>
     */
    public static function locales(): array
    {
        return ['locales' => ['sometimes', 'array'], 'locales.*' => [Rule::in(Locale::SUPPORTED)]];
    }

    /**
     * Ein einfacher String (alte Formulare, Tests, API) gilt als Deutsch.
     *
     * @param  array<string, mixed>  $data
     * @param  list<string>  $fields
     * @return array<string, mixed>
     */
    public static function normalize(array $data, array $fields): array
    {
        $changes = [];
        foreach ($fields as $field) {
            if (array_key_exists($field, $data) && ! is_array($data[$field])) {
                $changes[$field] = [Locale::DEFAULT => $data[$field]];
            }
        }
        if (array_key_exists('locales', $data) && is_array($data['locales']) && ! in_array(Locale::DEFAULT, $data['locales'], true)) {
            $changes['locales'] = [Locale::DEFAULT, ...$data['locales']];
        }

        return $changes;
    }
}
