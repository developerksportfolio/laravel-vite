<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\NormalizesTranslations;
use App\Support\ImageUpload;
use App\Support\TranslatedRules;
use Illuminate\Foundation\Http\FormRequest;

class PageRequest extends FormRequest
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
            ...TranslatedRules::for('body', ['nullable', 'string']),
            'is_published' => ['boolean'],
            'image' => ImageUpload::rules(),
            'image_remove' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [...TranslatedRules::attributes('title', (string) __('admin.pages.title_label')), ...TranslatedRules::attributes('body', (string) __('admin.pages.body'))];
    }

    /** @return list<string> */
    protected function translatedFields(): array
    {
        return ['title', 'body'];
    }
}
