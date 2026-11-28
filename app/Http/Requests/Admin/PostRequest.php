<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\NormalizesTranslations;
use App\Support\ImageUpload;
use App\Support\TranslatedRules;
use Illuminate\Foundation\Http\FormRequest;

class PostRequest extends FormRequest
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
            'type' => ['required', 'in:news,event,job'],
            ...TranslatedRules::for('title', ['required', 'string', 'max:255']),
            ...TranslatedRules::for('body', ['nullable', 'string']),
            'published_on' => ['required', 'date'],
            'is_published' => ['boolean'],
            'publish_at' => ['nullable', 'date'],
            'image' => ImageUpload::rules(),
            'image_remove' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['type' => (string) __('admin.posts.type'), ...TranslatedRules::attributes('title', (string) __('admin.posts.title_label')), 'published_on' => (string) __('admin.posts.date'), 'publish_at' => (string) __('admin.posts.publish_at'), 'image' => (string) __('admin.posts.image')];
    }

    /** @return list<string> */
    protected function translatedFields(): array
    {
        return ['title', 'body'];
    }
}
