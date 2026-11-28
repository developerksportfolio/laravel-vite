<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __invoke(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $base = fn () => Booking::query()
            ->whereIn('participant_id', $user->participants()->select('id'))
            ->with(['courseDate.course', 'courseDate.location', 'participant'])
            ->join('course_dates', 'course_dates.id', '=', 'bookings.course_date_id')
            ->select('bookings.*');

        $active = [BookingStatus::Confirmed->value, BookingStatus::Waitlist->value];

        return view('account.index', [
            'user' => $user,
            'upcoming' => $base()->whereIn('bookings.status', $active)
                ->where(fn (Builder $q) => $q->whereDate('course_dates.starts_on', '>=', today()))
                ->orderBy('course_dates.starts_on')->orderBy('course_dates.time_from')->get(),
            'past' => $base()->whereIn('bookings.status', $active)
                ->whereDate('course_dates.starts_on', '<', today())
                ->orderByDesc('course_dates.starts_on')->limit(20)->get(),
            'cancelled' => $base()->where('bookings.status', BookingStatus::Cancelled->value)
                ->orderByDesc('bookings.cancelled_at')->orderByDesc('bookings.id')->limit(10)->get(),
        ]);
    }
}
