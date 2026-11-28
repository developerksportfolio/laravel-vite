<?php

namespace App\Http\Controllers\Trainer;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\CourseDate;
use App\Models\Trainer;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Eigene Termine eines Trainers – Teilnehmer nur mit Name, Alter und Telefon (Datenschutz).
 */
class DateController extends Controller
{
    public function index(Request $request): View
    {
        $trainer = $this->trainer($request);
        if (! $trainer) {
            return view('trainer.unlinked');
        }

        $dates = CourseDate::withBookingCounts()->with(['course', 'location'])
            ->where('trainer_id', $trainer->id)
            ->whereDate('starts_on', '>=', today()->subDays(60))
            ->orderBy('starts_on')->orderBy('time_from')
            ->get();

        return view('trainer.dates.index', [
            'upcoming' => $dates->filter(fn (CourseDate $d) => $d->starts_on->gte(today()))->values(),
            'past' => $dates->filter(fn (CourseDate $d) => $d->starts_on->lt(today()))->sortByDesc('starts_on')->values(),
        ]);
    }

    public function show(Request $request, CourseDate $date): View
    {
        $trainer = $this->trainer($request);
        abort_unless($trainer && $date->trainer_id === $trainer->id, 404);

        $date->load(['course', 'location']);
        $participants = $date->bookings()
            ->where('status', BookingStatus::Confirmed->value)
            ->with('participant.user')->orderBy('id')->get()
            ->map(fn ($booking) => $booking->participant);

        return view('trainer.dates.show', [
            'date' => $date,
            'participants' => $participants,
            'waitlistCount' => $date->bookings()->where('status', BookingStatus::Waitlist->value)->count(),
        ]);
    }

    private function trainer(Request $request): ?Trainer
    {
        return $request->user()?->trainer;
    }
}
