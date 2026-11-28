<?php

namespace App\Rules;

use App\Support\Money;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Euro-Betrag, der auch negativ sein darf (z. B. Saldo Vorjahr): „-120,00“.
 */
class SignedEuroAmount implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }
        if (! is_string($value) && ! is_numeric($value) || self::parse((string) $value) === null) {
            $fail(__('messages.invalid_signed_amount'));
        }
    }

    public static function parse(?string $value): ?int
    {
        $value = trim((string) $value);
        $negative = str_starts_with($value, '-');
        $cents = Money::parse($negative ? substr($value, 1) : $value);

        return $cents === null ? null : ($negative ? -$cents : $cents);
    }
}
