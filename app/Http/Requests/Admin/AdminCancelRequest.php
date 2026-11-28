<?php

namespace App\Http\Requests\Admin;

use App\Rules\EuroAmount;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;

class AdminCancelRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'fee' => ['nullable', new EuroAmount],
            'notify' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['fee' => (string) __('admin.bookings.fields.fee')];
    }

    public function feeCents(): ?int
    {
        return $this->filled('fee') ? Money::parse($this->string('fee')->toString()) : null;
    }
}
