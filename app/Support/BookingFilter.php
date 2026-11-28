<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Database\Eloquent\Builder;

/**
 * Filter der Buchungsliste – auch für die Exporte, damit Liste und Datei übereinstimmen.
 */
final class BookingFilter
{
    /**
     * @param  Builder<Booking>  $query
     * @param  array<string, mixed>  $input
     * @return Builder<Booking>
     */
    public static function apply(Builder $query, array $input): Builder
    {
        $q = trim(is_string($input['q'] ?? null) ? $input['q'] : '');
        if ($q !== '') {
            $like = Like::contains($q);
            $query->where(function (Builder $w) use ($like) {
                $w->whereHas('participant', fn (Builder $p) => $p->where('first_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like)
                    ->orWhereRaw("CONCAT(first_name, ' ', last_name) like ?", [$like]))
                    ->orWhereHas('participant.user', fn (Builder $u) => $u->where('name', 'like', $like)->orWhere('email', 'like', $like));
            });
        }

        $status = BookingStatus::tryFrom(is_string($input['status'] ?? null) ? $input['status'] : '');
        if ($status) {
            $query->where('bookings.status', $status->value);
        }

        if (($input['zahlung'] ?? null) === 'offen') {
            $query->whereOpen();
        }

        if (is_numeric($input['termin'] ?? null)) {
            $query->where('bookings.course_date_id', (int) $input['termin']);
        }

        return $query;
    }
}
