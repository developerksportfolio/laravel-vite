<?php

namespace App\Models;

use App\Models\Concerns\HasLocaleVisibility;
use App\Models\Concerns\HasTranslatedContent;
use App\Support\Locale;
use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string|null $body
 * @property string|null $image_path
 * @property bool $is_published
 */
class Page extends Model
{
    use HasLocaleVisibility;
    use HasTranslatedContent;

    /** @var list<string> */
    public array $translatable = ['title', 'body'];

    /** @var list<string> */
    protected array $translatableHtml = ['body'];

    /** @use HasFactory<PageFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    protected $attributes = ['is_published' => true];

    protected $fillable = ['slug', 'title', 'body', 'image_path', 'is_published', 'locales'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    /**
     * @param  Builder<Page>  $query
     * @return Builder<Page>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /** Rechtsseiten sind immer in allen Sprachen sichtbar (AGB beim Buchen, Datenschutz beim Newsletter, Impressum). */
    public const ALWAYS_VISIBLE = ['agb', 'datenschutz', 'impressum'];

    public function isVisibleIn(string $locale): bool
    {
        return in_array($this->slug, self::ALWAYS_VISIBLE, true)
            || $locale === Locale::DEFAULT
            || in_array($locale, $this->visibleLocales(), true);
    }

    /**
     * @param  Builder<Page>  $query
     * @return Builder<Page>
     */
    public function scopeVisibleIn(Builder $query, ?string $locale = null): Builder
    {
        $locale ??= app()->getLocale();

        return $locale === Locale::DEFAULT ? $query
            : $query->where(fn (Builder $q) => $q->whereIn('slug', self::ALWAYS_VISIBLE)->orWhereJsonContains('locales', $locale));
    }

    public static function findBySlug(string $slug): ?self
    {
        return static::query()->where('slug', $slug)->first();
    }
}
