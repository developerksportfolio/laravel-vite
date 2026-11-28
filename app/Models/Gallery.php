<?php

namespace App\Models;

use App\Models\Concerns\HasLocaleVisibility;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\HasTranslatedContent;
use Database\Factories\GalleryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string|null $description
 * @property Carbon|null $taken_on
 * @property bool $is_published
 * @property-read GalleryItem|null $cover
 */
class Gallery extends Model
{
    use HasLocaleVisibility;
    use HasTranslatedContent;

    /** @var list<string> */
    public array $translatable = ['title', 'description'];

    /** @var list<string> */
    protected array $translatableHtml = ['description'];

    /** @use HasFactory<GalleryFactory> */
    use HasFactory, HasSlug;

    /** @var array<string, mixed> */
    protected $attributes = ['is_published' => true];

    protected $fillable = ['title', 'slug', 'description', 'taken_on', 'is_published', 'locales'];

    protected function casts(): array
    {
        return ['taken_on' => 'date', 'is_published' => 'boolean'];
    }

    /**
     * @param  Builder<Gallery>  $query
     * @return Builder<Gallery>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /**
     * @return HasMany<GalleryItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(GalleryItem::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Erstes Foto als Vorschaubild.
     *
     * @return HasOne<GalleryItem, $this>
     */
    public function cover(): HasOne
    {
        return $this->hasOne(GalleryItem::class)->ofMany(
            ['sort_order' => 'min', 'id' => 'min'],
            fn (Builder $q) => $q->where('type', 'photo'),
        );
    }
}
