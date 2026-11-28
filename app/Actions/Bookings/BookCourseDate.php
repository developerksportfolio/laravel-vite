<?php

namespace App\Actions\Bookings;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Exceptions\BookingNotPossible;
use App\Models\Booking;
use App\Models\CourseDate;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Bucht einen Termin für Teilnehmer eines Kontos – mit Sperre gegen Überbuchung.
 */
final class BookCourseDate
{
    /**
     * @param  array<int|string>  $participantIds
     */
    public function handle(User $user, CourseDate $date, array $participantIds, ?string $note = null): BookingResult
    {
        return DB::transaction(function () use ($user, $date, $participantIds, $note) {
            $date = CourseDate::lockForBooking($date->id);
            $date->load('course');

            if (! $date->is_bookable_online || $date->starts_on->lt(today()) || ! $date->course->is_published) {
                throw new BookingNotPossible(__('booking.errors.not_online'));
            }

            $ids = array_values(array_unique(array_map('intval', $participantIds)));
            $participants = $user->participants()->whereKey($ids)->get()->keyBy('id');
            if ($ids === [] || $participants->count() !== count($ids)) {
                throw new BookingNotPossible(__('booking.errors.invalid_participants'));
            }

            $result = new BookingResult;

            foreach ($ids as $id) {
                $participant = $participants[$id];
                $existing = Booking::where('course_date_id', $date->id)->where('participant_id', $id)->first();

                if ($existing && $existing->status !== BookingStatus::Cancelled) {
                    $result->alreadyBooked[] = $participant;

                    continue;
                }

                // Frisch zählen – vorherige Vergaben dieser Schleife sind bereits gespeichert.
                $fresh = CourseDate::withBookingCounts()->findOrFail($date->id);

                if ($fresh->freeSpotsForNewcomers() > 0) {
                    $status = BookingStatus::Confirmed;
                    $position = null;
                } elseif ($fresh->waitlistCount() < $fresh->waitlist_capacity) {
                    $status = BookingStatus::Waitlist;
                    $position = (int) $date->bookings()->where('status', BookingStatus::Waitlist->value)->max('waitlist_position') + 1;
                } else {
                    $result->rejected[] = $participant;

                    continue;
                }

                $booking = Booking::updateOrCreate(
                    ['course_date_id' => $date->id, 'participant_id' => $id],
                    [
                        'status' => $status,
                        'source' => BookingSource::Online,
                        'price_cents' => $date->price_cents,
                        'waitlist_position' => $position,
                        'terms_accepted_at' => now(),
                        'cancelled_at' => null,
                        'note' => $note,
                    ],
                );

                if ($status === BookingStatus::Confirmed) {
                    $result->confirmed[] = $booking;
                } else {
                    $result->waitlisted[] = $booking;
                }
            }

            return $result;
        });
    }
}
