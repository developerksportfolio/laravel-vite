<?php

namespace App\Http\Requests\Admin;

use App\Models\VoucherTemplate;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class NewsletterRequest extends FormRequest
{
    /** Das Formular schickt „Vorlage:Wert“ in einem Feld (ohne JavaScript). */
    protected function prepareForValidation(): void
    {
        if ($this->has('voucher')) {
            [$template, $value] = array_pad(explode(':', $this->string('voucher')->toString(), 2), 2, null);
            $this->merge(['voucher_template_id' => $template ?: null, 'voucher_value_cents' => $value ?: null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string'],
            'voucher_template_id' => ['nullable', 'integer', 'exists:voucher_templates,id'],
            'voucher_value_cents' => ['nullable', 'required_with:voucher_template_id', 'integer', function (string $attribute, mixed $value, Closure $fail) {
                $template = VoucherTemplate::find($this->integer('voucher_template_id'));
                if (! $template || ! in_array((int) $value, $template->values, true)) {
                    $fail(__('admin.newsletters.pick_template_value'));
                }
            }],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'subject' => (string) __('admin.newsletters.subject'),
            'body' => (string) __('admin.newsletters.body'),
            'voucher_template_id' => (string) __('admin.newsletters.attributes.voucher_template_id'),
            'voucher_value_cents' => (string) __('admin.newsletters.attributes.voucher_value_cents'),
        ];
    }

    /**
     * @return array{subject: string, body: string, voucher_template_id: ?int, voucher_value_cents: ?int}
     */
    public function toModel(): array
    {
        $withVoucher = $this->filled('voucher_template_id');

        return [
            'subject' => $this->string('subject')->toString(),
            'body' => $this->string('body')->toString(),
            'voucher_template_id' => $withVoucher ? $this->integer('voucher_template_id') : null,
            'voucher_value_cents' => $withVoucher ? $this->integer('voucher_value_cents') : null,
        ];
    }
}
