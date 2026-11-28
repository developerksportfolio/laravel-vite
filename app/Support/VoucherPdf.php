<?php

namespace App\Support;

use App\Models\Voucher;
use Barryvdh\DomPDF\Facade\Pdf;

final class VoucherPdf
{
    /** Rendert in $locale (Standard: aktuelle Sprache). */
    public static function render(Voucher $voucher, ?string $locale = null): string
    {
        $voucher->loadMissing('template');

        return Locale::using($locale ?? app()->getLocale(), fn () => Pdf::loadView('pdf.voucher', ['voucher' => $voucher, 'site' => app(Settings::class)->all()])
            ->setPaper('a5', 'landscape')->output());
    }

    public static function filename(Voucher $voucher): string
    {
        return __('pdf.voucher.filename', ['code' => $voucher->code ?? $voucher->reference()]);
    }
}
