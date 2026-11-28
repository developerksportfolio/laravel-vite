<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingsRequest;
use App\Support\Html;
use App\Support\ImageUpload;
use App\Support\Locale;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SettingsController extends Controller
{
    private const KEYS = ['site_name', 'tagline', 'accent_color', 'contact_email', 'contact_phone', 'contact_address',
        'contact_website', 'seo_city', 'seo_keywords', 'home_title', 'home_text', 'payment_methods', 'voucher_payment_info', 'voucher_valid_years', 'team_locale'];

    public function edit(Settings $settings): View
    {
        return view('admin.settings.edit', [
            'values' => Locale::using(Locale::DEFAULT, fn () => $settings->all()),
            'activeLocales' => $settings->activeLocales(),
            'translations' => collect(Settings::TRANSLATABLE)->mapWithKeys(fn (string $k) => [$k => $settings->translations($k)])->all(),
        ]);
    }

    /**
     * Legt neue Logo-, Hintergrundbild- und Videodateien ab. Scheitert eine, werden die schon abgelegten wieder gelöscht.
     *
     * @return array<string, string>
     */
    private function storeUploads(SettingsRequest $request): array
    {
        $stored = [];
        try {
            foreach (['logo' => 600, 'home_hero_image' => 2000] as $field => $width) {
                $file = $request->file($field);
                if ($file instanceof UploadedFile) {
                    $stored[$field] = ImageUpload::store($file, 'branding', $width, $field);
                }
            }
            $video = $request->file('home_hero_video');
            if ($video instanceof UploadedFile) {
                $path = $video->store('branding', 'public');
                if ($path === false) {
                    throw ValidationException::withMessages(['home_hero_video' => __('validation.uploaded', ['attribute' => __('admin.settings.attributes.home_hero_video')])]);
                }
                $stored['home_hero_video'] = $path;
            }
        } catch (ValidationException $e) {
            Storage::disk('public')->delete(array_values($stored));
            throw $e;
        }

        return $stored;
    }

    public function update(SettingsRequest $request, Settings $settings): RedirectResponse
    {
        $data = $request->validated();
        $data['accent_color'] = strtolower($data['accent_color']);

        // Dateien zuerst alle ablegen – ist eine unlesbar, wird gar nichts gespeichert (auch nicht die anderen).
        $uploads = $this->storeUploads($request);
        foreach (['logo' => 'logo_path', 'home_hero_image' => 'home_hero_image', 'home_hero_video' => 'home_hero_video'] as $field => $key) {
            $current = $settings->get($key);
            $current = is_string($current) ? $current : null;
            if (isset($uploads[$field])) {
                $settings->set($key, $uploads[$field]);
                ImageUpload::delete($current);
            } elseif ($request->boolean("{$field}_remove")) {
                $settings->set($key, null);
                ImageUpload::delete($current);
            }
        }

        foreach (self::KEYS as $key) {
            if (in_array($key, Settings::TRANSLATABLE, true)) {
                // Je Sprache speichern: Deutsch unter „home_title“, die anderen unter „home_title.en“ usw.
                foreach (Locale::SUPPORTED as $locale) {
                    $value = $data[$key][$locale] ?? null;
                    $value = $key === 'home_text' ? Html::clean($value) : $value;
                    $settings->set($locale === Locale::DEFAULT ? $key : "{$key}.{$locale}", $value === '' ? null : $value);
                }

                continue;
            }
            $settings->set($key, ($data[$key] ?? null) === '' ? null : ($data[$key] ?? null));
        }

        if ($request->has('active_locales')) {
            $settings->set('active_locales', array_values(array_unique([Locale::DEFAULT, ...(array) $request->input('active_locales')])));
        }

        return redirect()->route('admin.settings.edit')->with('status', __('admin.settings.saved'));
    }
}
