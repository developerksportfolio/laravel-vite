<?php

namespace App\Http\Controllers;

use App\Actions\Bookings\BookCourseDate;
use App\Actions\Bookings\BookingResult;
use App\Actions\Vouchers\RedeemVoucher;
use App\Enums\BookingStatus;
use App\Exceptions\BookingNotPossible;
use App\Http\Requests\StoreBookingRequest;
use App\Models\CourseDate;
use App\Models\User;
use App\Notifications\BookingConfirmed;
use App\Notifications\BookingReceivedForProvider;
use App\Support\Money;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function create(Request $request, CourseDate $courseDate): View
    {
        $this->ensureVisible($courseDate);

        /** @var User $user */
        $user = $request->user();
        $user->accountHolder();

        $date = CourseDate::withBookingCounts()->with(['course', 'location', 'trainer'])->findOrFail($courseDate->id);
        $existing = $date->bookings()
            ->whereIn('participant_id', $user->participants()->select('id'))
            ->where('status', '!=', BookingStatus::Cancelled->value)
            ->get()
            ->keyBy('participant_id');

        return view('bookings.create', [
            'date' => $date,
            'participants' => $user->participants()->orderByDesc('is_account_holder')->orderBy('first_name')->get(),
            'existing' => $existing,
            'user' => $user,
        ]);
    }

    public function store(StoreBookingRequest $request, CourseDate $courseDate, BookCourseDate $book, RedeemVoucher $redeem): RedirectResponse
    {
        $this->ensureVisible($courseDate);

        /** @var User $user */
        $user = $request->user();
        $user->update(['phone' => $request->string('phone')->trim()->toString()]);

        try {
            $result = $book->handle($user, $courseDate, (array) $request->input('participant_ids'), $request->input('note'));
        } catch (BookingNotPossible $e) {
            return back()->withInput()->withErrors(['booking' => $e->getMessage()]);
        }

        $voucherNote = $request->filled('voucher_code')
            ? $this->redeemVoucher($redeem, $request->string('voucher_code')->toString(), $result, $user)
            : null;

        if (! $result->isEmpty()) {
            $user->notify(new BookingConfirmed($result));
            if ($provider = app(Settings::class)->get('contact_email')) {
                Notification::route('mail', $provider)->notify((new BookingReceivedForProvider($result, $user))->locale(app(Settings::class)->teamLocale()));
            }
        }

        return redirect()->route('account')->with('status', trim($this->summary($result).' '.$voucherNote));
    }

    private function ensureVisible(CourseDate $date): void
    {
        abort_unless($date->course->is_published && $date->starts_on->greaterThanOrEqualTo(today()), 404);
    }

    /**
     * Verteilt den Gutschein nacheinander auf die neu bestätigten Plätze, bis er aufgebraucht ist.
     */
    private function redeemVoucher(RedeemVoucher $redeem, string $code, BookingResult $result, User $user): string
    {
        if ($result->confirmed === []) {
            return __('booking.voucher.not_applied');
        }

        $total = 0;
        foreach ($result->confirmed as $booking) {
            try {
                $total += $redeem->handle($code, $booking, $user)->amount_cents;
            } catch (ValidationException) {
                // z. B. nichts offen (kostenloser Platz) – nächsten Platz versuchen; ist der Gutschein leer, scheitern alle weiteren auch.
                continue;
            }
        }

        return $total > 0
            ? __('booking.voucher.applied', ['amount' => Money::format($total)])
            : __('booking.voucher.failed');
    }

    private function summary(BookingResult $r): string
    {
        $parts = [];
        if ($c = count($r->confirmed)) {
            $parts[] = trans_choice('booking.summary.confirmed', $c);
        }
        if ($w = count($r->waitlisted)) {
            $parts[] = trans_choice('booking.summary.waitlisted', $w);
        }
        if ($r->alreadyBooked) {
            $parts[] = __('booking.summary.already_booked', ['names' => implode(', ', array_map(fn ($p) => $p->full_name, $r->alreadyBooked))]);
        }
        if ($r->rejected) {
            $parts[] = __('booking.summary.rejected', ['names' => implode(', ', array_map(fn ($p) => $p->full_name, $r->rejected))]);
        }

        return ($parts ? implode(', ', $parts) : __('booking.summary.nothing')).'.';
    }
}
