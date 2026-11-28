<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use App\Models\Concerns\HasTranslatedContent;
use App\Support\TranslatedQuery;
use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int|null $category_id
 * @property string $title
 * @property string $slug
 * @property string|null $summary
 * @property string|null $description
 * @property string|null $goal
 * @property string|null $requirements
 * @property string|null $age_group
 * @property int|null $age_min
 * @property int|null $age_max
 * @property string|null $duration
 * @property string|null $certificate
 * @property string|null $admin_note
 * @property string|null $image_path
 * @property bool $is_published
 * @property int $sort_order
 * @property-read Category|null $category
 * @property-read CourseDate|null $nextDate
 */
class Course extends Model
{
    use HasTranslatedContent;

    /** @var list<string> */
    public array $translatable = ['title', 'summary', 'description', 'goal', 'requirements', 'age_group', 'duration', 'certificate'];

    /** @var list<string> */
    protected array $translatableHtml = ['description', 'goal', 'requirements'];

    /** @use HasFactory<CourseFactory> */
    use HasFactory, HasSlug;

    protected $fillable = [
        'category_id', 'title', 'slug', 'summary', 'description', 'goal', 'requirements',
        'age_group', 'age_min', 'age_max', 'duration', 'certificate', 'admin_note', 'image_path', 'is_published', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'age_min' => 'integer',
            'age_max' => 'integer',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @param  Builder<Course>  $query
     * @return Builder<Course>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /** Bild für Karte und Kursseite: eigenes Bild, sonst Kategorie-, sonst Elternkategorie-Bild. */
    public function coverImagePath(): ?string
    {
        return $this->image_path ?: $this->category?->image_path ?: $this->category?->parent?->image_path ?: null;
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<CourseDate, $this>
     */
    public function dates(): HasMany
    {
        return $this->hasMany(CourseDate::class)->orderBy('starts_on')->orderBy('time_from');
    }

    /**
     * Veröffentlicht und mit mindestens einem kommenden Termin.
     *
     * @param  Builder<Course>  $query
     * @return Builder<Course>
     */
    public function scopeListable(Builder $query): Builder
    {
        return $query->published()->whereHas('dates', fn (Builder $q) => $q->whereDate('starts_on', '>=', today()));
    }

    /**
     * Sortiert nach dem frühesten kommenden Termin.
     *
     * @param  Builder<Course>  $query
     * @return Builder<Course>
     */
    public function scopeOrderByNextDate(Builder $query): Builder
    {
        return $query->orderBy(
            CourseDate::query()->selectRaw('min(starts_on)')
                ->whereColumn('course_dates.course_id', 'courses.id')
                ->whereDate('starts_on', '>=', today())
        )->tap(fn ($q) => TranslatedQuery::orderBy($q, 'title'));
    }

    /**
     * Der nächste kommende Termin (für Kurskarten).
     *
     * @return HasOne<CourseDate, $this>
     */
    public function nextDate(): HasOne
    {
        return $this->hasOne(CourseDate::class)->ofMany(
            ['starts_on' => 'min', 'id' => 'min'],
            fn (Builder $q) => $q->whereDate('starts_on', '>=', today()),
        );
    }

    /**
     * @return HasMany<CourseDate, $this>
     */
    public function upcomingDates(): HasMany
    {
        return $this->dates()->whereDate('starts_on', '>=', today());
    }
}
