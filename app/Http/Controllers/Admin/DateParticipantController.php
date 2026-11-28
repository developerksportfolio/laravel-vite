<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\AdminBookCourseDate;
use App\Actions\Admin\ManageWaitlist;
use App\Enums\BookingStatus;
use App\Exceptions\BookingNotPossible;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Course;
use App\Models\CourseDate;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DateParticipantController extends Controller
{
    public function index(Request $request, Course $course, CourseDate $date): View
    {
        $email = trim($request->string('kunde')->toString());
        $customer = $email !== '' ? User::with('participants')->where('email', mb_strtolower($email))->first() : null;

        $date = CourseDate::withBookingCounts()->with(['location', 'trainer'])->findOrFail($date->id);
        $bookings = $date->bookings()->with(['participant.user', 'payments'])->orderBy('waitlist_position')->orderBy('id')->get()
            ->groupBy(fn (Booking $b) => $b->status->value);

        return view('admin.participants.index', [
            'course' => $course,
            'date' => $date,
            'confirmed' => $bookings->get(BookingStatus::Confirmed->value, collect()),
            'waitlist' => $bookings->get(BookingStatus::Waitlist->value, collect()),
            'cancelled' => $bookings->get(BookingStatus::Cancelled->value, collect()),
            'customerEmail' => $email,
            'customer' => $customer,
        ]);
    }

    public function store(Request $request, Course $course, CourseDate $date, AdminBookCourseDate $book): RedirectResponse
    {
        $data = $request->validate([
            'participant_ids' => ['required', 'array', 'min:1'],
            'participant_ids.*' => ['integer'],
            'notify' => ['boolean'],
        ], [], ['participant_ids' => __('admin.participants.attributes.participant_ids')]);

        $participants = Participant::with('user')->whereKey($data['participant_ids'])->get();
        if ($participants->count() !== count(array_unique($data['participant_ids'])) || $participants->pluck('user_id')->unique()->count() !== 1) {
            throw ValidationException::withMessages(['participant_ids' => __('admin.participants.one_account')]);
        }

        $result = $book->handle($date, $participants, $request->boolean('notify'));

        $parts = [
            (string) __('admin.participants.result_confirmed', ['count' => count($result->confirmed)]),
            (string) __('admin.participants.result_waitlisted', ['count' => count($result->waitlisted)]),
        ];
        if ($result->alreadyBooked !== []) {
            $parts[] = (string) __('admin.participants.result_already', ['names' => collect($result->alreadyBooked)->map(fn (Participant $p) => $p->full_name)->join(', ')]);
        }

        return redirect()->route('admin.courses.dates.participants.index', [$course, $date])->with('status', __('admin.participants.booked', ['parts' => implode(', ', $parts)]));
    }

    public function up(Course $course, CourseDate $date, Booking $booking, ManageWaitlist $waitlist): RedirectResponse
    {
        $waitlist->move($booking, 'up');

        return redirect()->route('admin.courses.dates.participants.index', [$course, $date]);
    }

    public function down(Course $course, CourseDate $date, Booking $booking, ManageWaitlist $waitlist): RedirectResponse
    {
        $waitlist->move($booking, 'down');

        return redirect()->route('admin.courses.dates.participants.index', [$course, $date]);
    }

    public function promote(Course $course, CourseDate $date, Booking $booking, ManageWaitlist $waitlist): RedirectResponse
    {
        try {
            $promoted = $waitlist->promote($booking);
        } catch (BookingNotPossible $e) {
            return back()->withErrors(['date' => $e->getMessage()]);
        }

        return redirect()->route('admin.courses.dates.participants.index', [$course, $date])
            ->with('status', __('admin.participants.promoted', ['name' => $promoted->participant->full_name]));
    }

    public function autoAdvance(Request $request, Course $course, CourseDate $date, ManageWaitlist $waitlist): RedirectResponse
    {
        $on = $request->boolean('auto_advance_waitlist');
        $promoted = $waitlist->setAutoAdvance($date, $on);

        $message = (string) __($on ? 'admin.participants.auto_advance_on' : 'admin.participants.auto_advance_paused');
        if ($promoted !== []) {
            $message .= ' '.(string) __('admin.bookings.promoted', ['names' => collect($promoted)->map(fn (Booking $b) => $b->participant->full_name)->join(', ')]);
        }

        return redirect()->route('admin.courses.dates.participants.index', [$course, $date])->with('status', $message);
    }
}
