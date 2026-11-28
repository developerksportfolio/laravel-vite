<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\NormalizesTranslations;
use App\Support\TranslatedRules;
use Illuminate\Foundation\Http\FormRequest;

class GalleryRequest extends FormRequest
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
        return [
            ...TranslatedRules::locales(),
            ...TranslatedRules::for('title', ['required', 'string', 'max:255']),
            ...TranslatedRules::for('description', ['nullable', 'string']),
            'taken_on' => ['nullable', 'date'],
            'is_published' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [...TranslatedRules::attributes('title', (string) __('admin.galleries.title_label')), ...TranslatedRules::attributes('description', (string) __('admin.galleries.description')), 'taken_on' => (string) __('admin.galleries.date')];
    }

    /** @return list<string> */
    protected function translatedFields(): array
    {
        return ['title', 'description'];
    }
}
