<?php

namespace App\Support;

use App\Models\Voucher;

/**
 * Gutscheincodes „XXXX-XXXX“ ohne leicht verwechselbare Zeichen (kein 0/O, 1/I/L).
 */
final class VoucherCode
{
    public const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public static function generate(): string
    {
        $chars = '';
        for ($i = 0; $i < 8; $i++) {
            $chars .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return substr($chars, 0, 4).'-'.substr($chars, 4);
    }

    public static function unique(): string
    {
        do {
            $code = self::generate();
        } while (Voucher::where('code', $code)->exists());

        return $code;
    }

    /** Großbuchstaben, ohne Leerzeichen/Bindestriche; 8 Zeichen werden als „XXXX-XXXX“ formatiert. */
    public static function normalize(string $input): string
    {
        $clean = strtoupper((string) preg_replace('/[\s\-]+/', '', $input));

        return strlen($clean) === 8 ? substr($clean, 0, 4).'-'.substr($clean, 4) : $clean;
    }
}
