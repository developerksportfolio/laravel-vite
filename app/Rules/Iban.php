<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * IBAN mit Prüfziffer (ISO 13616, mod 97). Erwartet bereits normalisierte Eingabe (siehe normalize()).
 */
class Iban implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::isValid($value)) {
            $fail(__('messages.invalid_iban'));
        }
    }

    public static function normalize(?string $value): ?string
    {
        $clean = strtoupper((string) preg_replace('/\s+/', '', (string) $value));

        return $clean === '' ? null : $clean;
    }

    public static function isValid(string $iban): bool
    {
        if (! preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/', $iban)) {
            return false;
        }
        $numeric = '';
        foreach (str_split(substr($iban, 4).substr($iban, 0, 4)) as $char) {
            $numeric .= ctype_alpha($char) ? (string) (ord($char) - 55) : $char;
        }

        return bcmod($numeric, '97') === '1';
    }

    /** „AT61 **** **** 3201“ – zur Anzeige, ohne die volle Nummer preiszugeben. */
    public static function mask(?string $iban): ?string
    {
        return $iban ? substr($iban, 0, 4).' **** **** '.substr($iban, -4) : null;
    }
}
