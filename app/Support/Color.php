<?php

namespace App\Support;

final class Color
{
    public static function isHex(?string $value): bool
    {
        return $value !== null && preg_match('/^#[0-9a-fA-F]{6}$/', $value) === 1;
    }

    /**
     * "#0e7490" → "14, 116, 144"
     */
    public static function rgb(string $hex): string
    {
        return implode(', ', self::channels($hex));
    }

    /**
     * Dunkelt jeden Kanal um $amount (0–1) ab.
     */
    public static function shade(string $hex, float $amount): string
    {
        $amount = max(0.0, min(1.0, $amount));

        return '#'.implode('', array_map(
            fn (int $c) => str_pad(dechex((int) round($c * (1 - $amount))), 2, '0', STR_PAD_LEFT),
            self::channels($hex),
        ));
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private static function channels(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [(int) hexdec(substr($hex, 0, 2)), (int) hexdec(substr($hex, 2, 2)), (int) hexdec(substr($hex, 4, 2))];
    }
}
