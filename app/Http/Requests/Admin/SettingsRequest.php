<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\NormalizesTranslations;
use App\Support\ImageUpload;
use App\Support\Locale;
use App\Support\Settings;
use App\Support\TranslatedRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SettingsRequest extends FormRequest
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
            'site_name' => ['required', 'string', 'max:100'],
            ...TranslatedRules::for('tagline', ['nullable', 'string', 'max:150']),
            'accent_color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}\z/'],
            'logo' => ImageUpload::rules(),
            'logo_remove' => ['boolean'],
            'home_hero_image' => ImageUpload::rules(),
            'home_hero_image_remove' => ['boolean'],
            'home_hero_video' => ['nullable', 'file', 'mimetypes:video/mp4,video/x-m4v,video/webm', 'max:20480'],
            'home_hero_video_remove' => ['boolean'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'contact_address' => ['nullable', 'string', 'max:255'],
            'contact_website' => ['nullable', 'url', 'max:255'],
            'seo_city' => ['nullable', 'string', 'max:255'],
            'seo_keywords' => ['nullable', 'string', 'max:255'],
            ...TranslatedRules::for('home_title', ['nullable', 'string', 'max:100']),
            ...TranslatedRules::for('home_text', ['nullable', 'string']),
            'payment_methods' => ['nullable', 'string', 'max:255'],
            ...TranslatedRules::for('voucher_payment_info', ['nullable', 'string', 'max:1000']),
            'voucher_valid_years' => ['nullable', 'integer', 'min:1', 'max:30'],
            'team_locale' => ['nullable', Rule::in(Locale::SUPPORTED)],
            'active_locales' => ['sometimes', 'array'],
            'active_locales.*' => [Rule::in(Locale::SUPPORTED)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $fields = ['site_name', 'tagline', 'accent_color', 'logo', 'home_hero_image', 'home_hero_video', 'contact_email', 'contact_phone', 'contact_address', 'contact_website',
            'home_title', 'home_text', 'payment_methods', 'voucher_payment_info', 'voucher_valid_years'];

        $attributes = collect($fields)->mapWithKeys(fn (string $f) => [$f => (string) __('admin.settings.attributes.'.$f)])->all();
        foreach (Settings::TRANSLATABLE as $f) {
            $attributes += TranslatedRules::attributes($f, $attributes[$f]);
        }

        return $attributes;
    }

    /** @return list<string> */
    protected function translatedFields(): array
    {
        return Settings::TRANSLATABLE;
    }
}
