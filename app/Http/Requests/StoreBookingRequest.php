<?php

namespace App\Http\Requests;

use App\Actions\Vouchers\RedeemVoucher;
use App\Models\Voucher;
use App\Support\VoucherCode;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'participant_ids' => ['required', 'array', 'min:1'],
            'participant_ids.*' => ['integer', 'distinct'],
            'phone' => ['required', 'string', 'max:40'],
            'note' => ['nullable', 'string', 'max:1000'],
            'terms' => ['accepted'],
            'voucher_code' => ['nullable', 'string', 'max:20', function (string $attribute, mixed $value, Closure $fail) {
                $voucher = is_string($value) ? Voucher::where('code', VoucherCode::normalize($value))->first() : null;
                if (! $voucher?->isRedeemable()) {
                    $fail(__(RedeemVoucher::INVALID));
                }
            }],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['participant_ids' => __('booking.attributes.participant_ids'), 'phone' => __('booking.attributes.phone'), 'note' => __('booking.attributes.note'), 'terms' => __('booking.attributes.terms')];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'participant_ids.required' => __('booking.errors.no_participant'),
            'terms.accepted' => __('booking.errors.terms'),
        ];
    }
}
