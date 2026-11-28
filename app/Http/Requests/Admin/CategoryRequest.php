<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\NormalizesTranslations;
use App\Models\Category;
use App\Support\ImageUpload;
use App\Support\TranslatedRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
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
        /** @var Category|null $category */
        $category = $this->route('category');

        return [
            ...TranslatedRules::for('name', ['required', 'string', 'max:100']),
            // Nur Wurzelkategorien als Eltern, nie die eigene Kategorie.
            'parent_id' => ['nullable', Rule::exists('categories', 'id')->whereNull('parent_id'), Rule::notIn(array_filter([$category?->id]))],
            'sport_id' => ['nullable', 'exists:sports,id'],
            ...TranslatedRules::for('description', ['nullable', 'string']),
            'image' => ImageUpload::rules(),
            'image_remove' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [...TranslatedRules::attributes('name', (string) __('admin.categories.name')), 'parent_id' => (string) __('admin.categories.parent'), 'sport_id' => (string) __('admin.categories.sport'), ...TranslatedRules::attributes('description', (string) __('admin.categories.description')), 'image' => (string) __('admin.categories.image')];
    }

    /** @return list<string> */
    protected function translatedFields(): array
    {
        return ['name', 'description'];
    }
}
