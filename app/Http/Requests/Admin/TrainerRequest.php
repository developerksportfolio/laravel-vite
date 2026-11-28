<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Models\Trainer;
use App\Rules\EuroAmount;
use App\Rules\Iban;
use App\Rules\SignedEuroAmount;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TrainerRequest extends FormRequest
{
    public const PAYROLL_FIELDS = ['hourly_wage', 'opening_balance', 'account_holder', 'iban', 'bic'];

    public function authorize(): bool
    {
        return true;
    }

    /** Lohn- und Bankfelder pflegt nur, wer manage-system darf (Admin). */
    public function canEditPayroll(): bool
    {
        return Gate::allows('manage-system');
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('iban')) {
            $this->merge(['iban' => Iban::normalize($this->string('iban')->toString())]);
        }
        if ($this->has('bic')) {
            $this->merge(['bic' => strtoupper(trim($this->string('bic')->toString())) ?: null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Trainer|null $trainer */
        $trainer = $this->route('trainer');

        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'user_id' => ['nullable', Rule::exists('users', 'id')->where('role', Role::Trainer->value),
                Rule::unique('trainers', 'user_id')->ignore($trainer?->id)],
            ...($this->canEditPayroll() ? [
                'hourly_wage' => ['nullable', new EuroAmount],
                'opening_balance' => ['nullable', new SignedEuroAmount],
                'account_holder' => ['nullable', 'string', 'max:255'],
                'iban' => ['nullable', new Iban],
                'bic' => ['nullable', 'regex:/^[A-Z]{6}[A-Z0-9]{2}([A-Z0-9]{3})?$/'],
            ] : []),
        ];
    }

    /**
     * Stammdaten ohne Lohn- und Bankfelder.
     *
     * @return array<string, mixed>
     */
    public function masterData(): array
    {
        $data = $this->safe()->except(self::PAYROLL_FIELDS);

        /** @var Trainer|null $trainer */
        $trainer = $this->route('trainer');
        if ($trainer instanceof Trainer && ! $this->canChangeAccount($trainer)) {
            unset($data['user_id']);
        }

        return $data;
    }

    /**
     * Das verknüpfte Konto bestimmt, wer Lohn, Saldo und Bankdaten sieht. Sobald solche Daten existieren,
     * darf es nur noch ein Admin ändern.
     */
    private function canChangeAccount(Trainer $trainer): bool
    {
        return $this->canEditPayroll()
            || ($trainer->hourly_wage_cents === null && $trainer->iban === null && $trainer->bic === null
                && $trainer->opening_balance_cents === 0
                && ! $trainer->billings()->exists() && ! $trainer->payouts()->exists());
    }

    /**
     * Setzt Lohn- und Bankfelder – nur für Admins, sonst passiert nichts.
     */
    public function applyPayroll(Trainer $trainer): void
    {
        if (! $this->canEditPayroll()) {
            return;
        }
        $trainer->hourly_wage_cents = $this->filled('hourly_wage') ? Money::parse($this->string('hourly_wage')->toString()) : null;
        $trainer->opening_balance_cents = (int) SignedEuroAmount::parse($this->string('opening_balance')->toString());
        $trainer->account_holder = $this->filled('account_holder') ? $this->string('account_holder')->toString() : null;
        $trainer->iban = $this->filled('iban') ? $this->string('iban')->toString() : null;
        $trainer->bic = $this->filled('bic') ? $this->string('bic')->toString() : null;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['first_name' => (string) __('admin.trainers.first_name'), 'last_name' => (string) __('admin.trainers.last_name'), 'email' => (string) __('admin.trainers.email'), 'phone' => (string) __('admin.trainers.phone'), 'bio' => (string) __('admin.trainers.bio'), 'user_id' => (string) __('admin.trainers.account'),
            'hourly_wage' => (string) __('admin.trainers.hourly_wage'), 'opening_balance' => (string) __('admin.trainers.opening_balance'), 'account_holder' => (string) __('admin.trainers.account_holder'), 'iban' => (string) __('admin.trainers.iban'), 'bic' => (string) __('admin.trainers.bic')];
    }
}
