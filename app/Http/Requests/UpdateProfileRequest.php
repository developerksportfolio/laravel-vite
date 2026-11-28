<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower(trim((string) $this->input('email')))]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:40'],
            'street' => ['nullable', 'string', 'max:255'],
            'zip_code' => ['nullable', 'string', 'max:10'],
            'city' => ['nullable', 'string', 'max:100'],
            'newsletter' => ['sometimes', 'boolean'],
            'locale' => ['sometimes', Rule::in($user->selectableLocales())],
            // E-Mail-Änderung nur mit aktuellem Passwort (Schutz bei fremd genutzter Sitzung).
            'current_password' => [Rule::requiredIf(fn () => $this->input('email') !== $user->email), 'nullable', 'current_password'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => __('messages.attributes.name'), 'email' => __('messages.attributes.email'), 'phone' => __('messages.attributes.phone'), 'street' => __('messages.attributes.street'), 'zip_code' => __('messages.attributes.zip_code'), 'city' => __('messages.attributes.city'), 'current_password' => __('messages.attributes.current_password')];
    }
}
