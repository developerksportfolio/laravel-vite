<?php

namespace App\Support;

/**
 * Dezimalzahlen aus Formularen (Komma oder Punkt, max. 2 Nachkommastellen) für decimal(5,2)-Spalten.
 */
final class Decimal
{
    public static function parse(?string $input): ?string
    {
        $value = str_replace(',', '.', trim((string) $input));
        if (! preg_match('/^\d{1,3}(\.\d{1,2})?$/', $value)) {
            return null;
        }

        return number_format((float) $value, 2, '.', '');
    }

    public static function format(string $value): string
    {
        return str_replace('.', ',', $value);
    }
}
