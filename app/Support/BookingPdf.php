<?php

namespace App\Support;

use App\Models\Booking;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * Anmeldebestätigung als PDF.
 */
final class BookingPdf
{
    /** Rendert in $locale (Standard: aktuelle Sprache). */
    public static function render(Booking $booking, ?string $locale = null): string
    {
        $booking->loadMissing(['courseDate.course', 'courseDate.location', 'courseDate.trainer', 'participant']);

        return Locale::using($locale ?? app()->getLocale(), fn () => Pdf::loadView('pdf.booking', [
            'booking' => $booking,
            'site' => app(Settings::class)->all(),
        ])->setPaper('a4')->output());
    }

    public static function filename(Booking $booking): string
    {
        return __('pdf.booking.filename', ['id' => $booking->id]);
    }
}
