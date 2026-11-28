<?php

namespace App\Http\Requests\Trainer;

use App\Enums\BillingStatus;
use App\Models\Trainer;
use App\Models\TrainerBilling;
use App\Support\Decimal;
use App\Support\Money;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class BillingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $trainer = $this->trainer();
        if (! $trainer) {
            return false;
        }
        // Beim Bearbeiten: nur eigene (sonst 404) und nur Entwürfe (sonst 403) – vor der Validierung.
        if ($this->route('billing') !== null) {
            $billing = $trainer->billings()->find((int) $this->route('billing'));
            abort_unless($billing !== null, 404);
            abort_unless($billing->status === BillingStatus::Draft, 403, (string) __('trainer.billings.locked'));
        }

        return true;
    }

    public function trainer(): ?Trainer
    {
        return $this->user()?->trainer;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'course_date_id' => ['required', 'integer',
                Rule::exists('course_dates', 'id')->where('trainer_id', $this->trainer()->id ?? 0)],
            'period' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/', function (string $attribute, mixed $value, Closure $fail) {
                if (is_string($value) && $value > now()->format('Y-m')) {
                    $fail(__('trainer.billings.period_future'));
                }
            }],
            'units' => ['required', 'integer', 'min:1', 'max:500'],
            'hours_per_unit' => ['required', function (string $attribute, mixed $value, Closure $fail) {
                $hours = Decimal::parse(is_scalar($value) ? (string) $value : null);
                if ($hours === null || (float) $hours < 0.25 || (float) $hours > 12) {
                    $fail(__('trainer.billings.hours_range'));
                }
            }],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['course_date_id.exists' => (string) __('trainer.billings.own_date')];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'course_date_id' => (string) __('trainer.date'),
            'period' => (string) __('trainer.month'),
            'units' => (string) __('trainer.units'),
            'hours_per_unit' => (string) __('trainer.hours_per_unit'),
            'note' => (string) __('trainer.note'),
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $trainer = $this->trainer();
            if (! $trainer?->hourly_wage_cents) {
                $validator->errors()->add('course_date_id', (string) __('trainer.billings.no_wage'));

                return;
            }
            $current = $this->route('billing');
            $existing = $current !== null ? $trainer->billings()->find((int) $current) : null;
            $hours = (string) Decimal::parse($this->string('hours_per_unit')->toString());
            $amount = TrainerBilling::calculate(
                $existing->hourly_wage_cents ?? (int) $trainer->hourly_wage_cents,
                (string) ($existing->value_factor ?? '1.00'),
                $hours,
                $this->integer('units'),
            );
            if ($amount > Money::MAX_CENTS) {
                $validator->errors()->add('units', (string) __('trainer.billings.amount_too_high'));

                return;
            }
            $duplicate = $trainer->billings()
                ->where('course_date_id', $this->integer('course_date_id'))
                ->where('period', $this->string('period')->toString())
                ->when($current !== null, fn ($q) => $q->whereKeyNot((int) $current))
                ->exists();
            if ($duplicate) {
                $validator->errors()->add('course_date_id', (string) __('trainer.billings.duplicate'));
            }
        }];
    }

    /**
     * @return array{course_date_id: int, period: string, units: int, hours_per_unit: string, note: ?string}
     */
    public function toModel(): array
    {
        return [
            'course_date_id' => $this->integer('course_date_id'),
            'period' => $this->string('period')->toString(),
            'units' => $this->integer('units'),
            'hours_per_unit' => (string) Decimal::parse($this->string('hours_per_unit')->toString()),
            'note' => $this->filled('note') ? $this->string('note')->toString() : null,
        ];
    }
}
