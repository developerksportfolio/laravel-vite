<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\NormalizesTranslations;
use App\Models\Sport;
use App\Support\TranslatedRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SportRequest extends FormRequest
{
    use NormalizesTranslations;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Sport|null $sport */
        $sport = $this->route('sport');

        return [
            ...TranslatedRules::for('name', ['required', 'string', 'max:100', Rule::unique('sports', 'name->de')->ignore($sport?->id)]),
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [...TranslatedRules::attributes('name', (string) __('admin.sports.name')), 'sort_order' => (string) __('admin.sports.sort_order')];
    }

    /** @return list<string> */
    protected function translatedFields(): array
    {
        return ['name'];
    }
}
