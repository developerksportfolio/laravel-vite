<?php

namespace App\Actions\Account;

use App\Actions\Bookings\CancelBooking;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * DSGVO: Konto löschen. Ohne Buchungen wird es entfernt, sonst anonymisiert –
 * Buchungen und Zahlungen bleiben für die Buchhaltung ohne Personenbezug erhalten.
 */
final class DeleteAccount
{
    public function __construct(private readonly CancelBooking $cancel) {}

    /**
     * @return 'deleted'|'anonymized'
     */
    public function handle(User $user, ?User $by = null): string
    {
        // Künftige Buchungen freigeben – Wartende rücken nach (deren Mails gehen normal raus).
        $active = Booking::query()
            ->whereIn('participant_id', $user->participants()->select('id'))
            ->whereIn('status', [BookingStatus::Confirmed->value, BookingStatus::Waitlist->value])
            ->whereHas('courseDate', fn ($q) => $q->whereDate('starts_on', '>=', today()))
            // Wartende zuerst: sonst rückt ein eigenes Kind nach und bekommt noch eine Mail.
            ->orderByRaw('status = ? desc', [BookingStatus::Waitlist->value])
            ->get();
        foreach ($active as $booking) {
            $this->cancel->handle($booking, notifyCustomer: false, by: $by ?? $user);
        }

        return DB::transaction(function () use ($user) {
            $this->forgetSessions($user);

            if (! $user->bookings()->exists()) {
                $user->delete();

                return 'deleted';
            }

            $user->forceFill([
                'name' => 'Gelöschtes Konto',
                'email' => "geloescht-{$user->id}@example.invalid",
                'phone' => null,
                'street' => null,
                'zip_code' => null,
                'city' => null,
                'password' => Hash::make(Str::random(64)),
                'legacy_password' => null,
                'remember_token' => null,
                'email_verified_at' => null,
                'anonymized_at' => now(),
            ])->save();

            $user->participants()->update(['first_name' => 'Gelöscht', 'last_name' => '', 'birth_date' => null, 'notes' => null]);
            Booking::whereIn('participant_id', $user->participants()->select('id'))->update(['note' => null]);

            return 'anonymized';
        });
    }

    private function forgetSessions(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::table((string) config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
    }
}
