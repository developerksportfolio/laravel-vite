<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\NormalizesTranslations;
use App\Support\ImageUpload;
use App\Support\TranslatedRules;
use Illuminate\Foundation\Http\FormRequest;

class CourseRequest extends FormRequest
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
            ...TranslatedRules::for('title', ['required', 'string', 'max:255']),
            'category_id' => ['nullable', 'exists:categories,id'],
            ...TranslatedRules::for('summary', ['nullable', 'string', 'max:255']),
            ...TranslatedRules::for('description', ['nullable', 'string']),
            ...TranslatedRules::for('goal', ['nullable', 'string']),
            ...TranslatedRules::for('requirements', ['nullable', 'string']),
            ...TranslatedRules::for('age_group', ['nullable', 'string', 'max:100']),
            'age_min' => ['nullable', 'integer', 'min:0', 'max:99'],
            'age_max' => ['nullable', 'integer', 'min:0', 'max:99', 'gte:age_min'],
            ...TranslatedRules::for('duration', ['nullable', 'string', 'max:255']),
            ...TranslatedRules::for('certificate', ['nullable', 'string', 'max:255']),
            'admin_note' => ['nullable', 'string', 'max:2000'],
            'image' => ImageUpload::rules(),
            'image_remove' => ['boolean'],
            'is_published' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $fields = ['title', 'category_id', 'summary', 'age_min', 'age_max', 'duration', 'certificate', 'image'];

        $attributes = collect($fields)->mapWithKeys(fn (string $f) => [$f => (string) __('admin.courses.attributes.'.$f)])->all();
        foreach (['title', 'summary', 'duration', 'certificate'] as $f) {
            $attributes += TranslatedRules::attributes($f, $attributes[$f]);
        }

        return $attributes;
    }

    /** @return list<string> */
    protected function translatedFields(): array
    {
        return ['title', 'summary', 'description', 'goal', 'requirements', 'age_group', 'duration', 'certificate'];
    }
}
