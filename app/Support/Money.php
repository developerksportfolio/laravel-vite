<?php

namespace App\Support;

final class Money
{
    /**
     * Cent → "€ 89,00" (österreichisches Format, geschütztes Leerzeichen).
     */
    /**
     * Betrag zur Anzeige in der Sprache $locale (Standard: aktuelle Sprache).
     * de: „€ 1.249,50“ · en: „€1,249.50“ · sq: „1.249,50 €“
     */
    public static function format(?int $cents, ?string $locale = null): ?string
    {
        if ($cents === null) {
            return null;
        }

        return match ($locale ?? app()->getLocale()) {
            'en' => '€'.number_format($cents / 100, 2, '.', ','),
            'sq' => number_format($cents / 100, 2, ',', '.')."\u{00A0}€",
            default => "€\u{00A0}".number_format($cents / 100, 2, ',', '.'),
        };
    }

    /** Betrag ohne Währungszeichen (z. B. für Exporte) im Zahlenformat der Sprache. */
    public static function plain(?int $cents, ?string $locale = null): ?string
    {
        if ($cents === null) {
            return null;
        }

        return ($locale ?? app()->getLocale()) === 'en'
            ? number_format($cents / 100, 2, '.', ',')
            : number_format($cents / 100, 2, ',', '.');
    }

    /** Obergrenze für Eingaben: 99.999,99 € (passt sicher in die Cent-Spalten). */
    public const MAX_CENTS = 9_999_999;

    /**
     * Euro-Eingabe → Cent. Akzeptiert "89", "89,5", "1.249,50", "1249.50", "€ 89,00".
     * Leer → null, ungültig, negativ oder über MAX_CENTS → null.
     */
    public static function parse(?string $input): ?int
    {
        $value = trim(str_replace(['€', "\u{00A0}", ' '], '', (string) $input));
        if ($value === '') {
            return null;
        }

        if (preg_match('/^\d{1,3}(\.\d{3})+(,\d{1,2})?$|^\d+(,\d{1,2})?$/', $value)) {
            // Deutsch: Punkt = Tausender, Komma = Dezimal
            $value = str_replace(['.', ','], ['', '.'], $value);
        } elseif (! preg_match('/^\d+(\.\d{1,2})?$/', $value)) {
            return null;
        }

        $cents = (int) round(((float) $value) * 100);

        return $cents <= self::MAX_CENTS ? $cents : null;
    }
}
