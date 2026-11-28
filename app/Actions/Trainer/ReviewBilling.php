<?php

namespace App\Actions\Trainer;

use App\Enums\BillingStatus;
use App\Models\TrainerBilling;
use App\Models\User;
use App\Notifications\BillingApproved;
use App\Notifications\BillingReturned;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Admin prüft Abrechnungen: freigeben (sperrt sie) oder mit Notiz zurückgeben.
 */
final class ReviewBilling
{
    public function approve(TrainerBilling $billing, User $by, ?string $valueFactor = null): void
    {
        $billing = DB::transaction(function () use ($billing, $by, $valueFactor) {
            $billing = TrainerBilling::lockForUpdate()->findOrFail($billing->id);
            if ($billing->status !== BillingStatus::Submitted) {
                throw ValidationException::withMessages(['status' => __('admin.payroll.only_submitted')]);
            }
            if ($valueFactor !== null) {
                $billing->value_factor = $valueFactor;
            }
            $billing->recalculate();
            if ($billing->amount_cents > Money::MAX_CENTS) {
                throw ValidationException::withMessages(['value_factor' => __('admin.payroll.amount_too_high')]);
            }
            $billing->status = BillingStatus::Approved;
            $billing->approved_at = now();
            $billing->approved_by = $by->id;
            $billing->review_note = null;
            $billing->save();

            return $billing;
        });

        $billing->trainer->user?->notify(new BillingApproved($billing));
    }

    public function return(TrainerBilling $billing, string $note): void
    {
        $billing = DB::transaction(function () use ($billing, $note) {
            $billing = TrainerBilling::lockForUpdate()->findOrFail($billing->id);
            if ($billing->status === BillingStatus::Draft) {
                throw ValidationException::withMessages(['status' => __('admin.payroll.already_draft')]);
            }
            // Gesperrt, sobald nach der Freigabe eine Auszahlung erfasst wurde – auch eine rückdatierte.
            if ($billing->status === BillingStatus::Approved && $billing->approved_at
                && $billing->trainer->payouts()->where(fn ($q) => $q
                    ->whereDate('paid_on', '>=', $billing->approved_at->toDateString())
                    ->orWhere('created_at', '>=', $billing->approved_at))->exists()) {
                throw ValidationException::withMessages(['status' => __('admin.payroll.already_paid')]);
            }

            $billing->status = BillingStatus::Draft;
            $billing->review_note = $note;
            $billing->approved_at = null;
            $billing->approved_by = null;
            $billing->submitted_at = null;
            $billing->save();

            return $billing;
        });

        $billing->trainer->user?->notify(new BillingReturned($billing));
    }
}
