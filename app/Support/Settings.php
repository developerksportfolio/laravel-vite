<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * Zentrale, im Admin pflegbare Einstellungen (Name, Logo, Farbe, Kontakt …).
 */
final class Settings
{
    public const CACHE_KEY = 'settings';

    public const DEFAULTS = [
        'site_name' => 'Kursplatz',
        'tagline' => 'Kurse buchen – einfach & schnell',
        'accent_color' => '#0e7490',
        'logo_path' => null,
        'contact_email' => null,
        'contact_phone' => null,
        'contact_address' => null,
        'contact_website' => null,
        'seo_city' => null,
        'seo_keywords' => null,
        'home_title' => 'Finde deinen Kurs.',
        'home_text' => null,
        'payment_methods' => 'Bar, Überweisung, Karte',
        'voucher_payment_info' => null,
        'voucher_valid_years' => 3,
        'team_locale' => 'de',
    ];

    /**
     * Pro Request gemerkte Werte – verhindert eine Cache-Abfrage je gerenderter View.
     *
     * @var array<string, mixed>|null
     */
    private ?array $stored = null;

    /** Texte, die Besucher sehen – je Sprache als eigener Schlüssel „home_title.en“ gespeichert, leer → Deutsch. */
    public const TRANSLATABLE = ['tagline', 'home_title', 'home_text', 'voucher_payment_info'];

    public function get(string $key, mixed $default = null): mixed
    {
        $stored = $this->stored();

        $locale = app()->getLocale();
        if ($locale !== Locale::DEFAULT && in_array($key, self::TRANSLATABLE, true) && filled($stored["{$key}.{$locale}"] ?? null)) {
            return $stored["{$key}.{$locale}"];
        }

        if (array_key_exists($key, $stored)) {
            return $stored[$key];
        }

        return $default ?? self::DEFAULTS[$key] ?? null;
    }

    public function set(string $key, mixed $value): void
    {
        Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        $this->flush();
    }

    /**
     * Verwirft gecachte und gemerkte Werte (z. B. nach einem zurückgerollten Import).
     */
    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->stored = null;
    }

    /**
     * Zahlungsarten für das Zahlungsjournal (Komma-Liste in den Einstellungen).
     *
     * @return list<string>
     */
    public function paymentMethods(): array
    {
        $raw = $this->get('payment_methods');

        return array_values(array_filter(array_map('trim', explode(',', is_string($raw) ? $raw : ''))));
    }

    /** Gültigkeit neuer Gutscheine in Jahren (bis Jahresende); null = unbegrenzt. */
    public function voucherValidYears(): ?int
    {
        $years = $this->get('voucher_valid_years');

        return is_numeric($years) && (int) $years > 0 ? (int) $years : null;
    }

    /**
     * Sprachen der Website für Besucher und Kunden – Deutsch immer, ohne Einstellung alle.
     *
     * @return list<string>
     */
    public function activeLocales(): array
    {
        $stored = $this->get('active_locales');
        if (! is_array($stored)) {
            return Locale::SUPPORTED;
        }

        return array_values(array_filter(Locale::SUPPORTED, fn (string $l) => $l === Locale::DEFAULT || in_array($l, $stored, true)));
    }

    /** Sprache der Mails ans Team (nur erlaubte Werte, sonst Deutsch). */
    public function teamLocale(): string
    {
        $locale = $this->get('team_locale');

        return Locale::isSupported(is_string($locale) ? $locale : null) ? (string) $locale : Locale::DEFAULT;
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $all = array_merge(self::DEFAULTS, $this->stored());
        foreach (self::TRANSLATABLE as $key) {
            $all[$key] = $this->get($key);
        }

        return $all;
    }

    /**
     * Gespeicherte Werte eines übersetzbaren Textes je Sprache (ohne Rückfall) – für das Einstellungsformular.
     *
     * @return array<string, mixed>
     */
    public function translations(string $key): array
    {
        $stored = $this->stored();
        $values = [];
        foreach (Locale::SUPPORTED as $locale) {
            $values[$locale] = $locale === Locale::DEFAULT
                ? ($stored[$key] ?? self::DEFAULTS[$key] ?? null)
                : ($stored["{$key}.{$locale}"] ?? null);
        }

        return $values;
    }

    /**
     * @return array<string, mixed>
     */
    private function stored(): array
    {
        return $this->stored ??= Cache::rememberForever(
            self::CACHE_KEY,
            fn () => Setting::query()->pluck('value', 'key')->all(),
        );
    }
}
