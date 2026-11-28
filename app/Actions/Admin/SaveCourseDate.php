<?php

namespace App\Actions\Admin;

use App\Actions\Bookings\WaitlistPromoter;
use App\Models\Booking;
use App\Models\Course;
use App\Models\CourseDate;
use App\Notifications\WaitlistPromoted;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Legt Termine an bzw. ändert sie – Kapazitätsänderungen mit Sperre und automatischem Nachrücken.
 */
final class SaveCourseDate
{
    public function __construct(private readonly WaitlistPromoter $promoter) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: CourseDate, 1: list<Booking>}
     */
    public function handle(Course $course, array $data, ?CourseDate $date = null): array
    {
        if (! $date) {
            return [$course->dates()->create($data), []];
        }

        [$date, $promoted] = DB::transaction(function () use ($date, $data) {
            $locked = CourseDate::lockForBooking($date->id);

            $confirmed = $locked->confirmedCount();
            if ((int) $data['capacity'] < $confirmed) {
                throw ValidationException::withMessages(['capacity' => trans_choice('admin.dates.capacity_taken', $confirmed)]);
            }

            $locked->update($data);

            return [$locked, $this->promoter->promote($locked)];
        });

        foreach ($promoted as $booking) {
            $booking->participant->user->notify(new WaitlistPromoted($booking));
        }

        return [$date, $promoted];
    }
}
