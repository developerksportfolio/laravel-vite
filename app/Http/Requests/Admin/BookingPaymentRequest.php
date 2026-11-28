<?php

namespace App\Http\Requests\Admin;

use App\Enums\PaymentType;
use App\Rules\EuroAmount;
use App\Support\Money;
use App\Support\Settings;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookingPaymentRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(PaymentType::class)],
            'amount' => ['required', new EuroAmount, function (string $attribute, mixed $value, Closure $fail) {
                if (Money::parse(is_scalar($value) ? (string) $value : null) === 0) {
                    $fail((string) __('admin.bookings.amount_positive'));
                }
            }],
            'booked_on' => ['required', 'date'],
            'method' => ['nullable', 'string', Rule::in(app(Settings::class)->paymentMethods())],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'type' => (string) __('admin.bookings.fields.type'),
            'amount' => (string) __('admin.bookings.fields.amount'),
            'booked_on' => (string) __('admin.bookings.fields.day'),
            'method' => (string) __('admin.bookings.fields.method'),
            'note' => (string) __('admin.bookings.fields.note'),
        ];
    }

    /**
     * @return array{type: string, amount_cents: int, booked_on: string, method: ?string, note: ?string}
     */
    public function toModel(): array
    {
        return [
            'type' => $this->string('type')->toString(),
            'amount_cents' => (int) Money::parse($this->string('amount')->toString()),
            'booked_on' => $this->string('booked_on')->toString(),
            'method' => $this->filled('method') ? $this->string('method')->toString() : null,
            'note' => $this->filled('note') ? $this->string('note')->toString() : null,
        ];
    }
}
