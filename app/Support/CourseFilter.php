<?php

namespace App\Support;

use App\Models\Course;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Säubert die GET-Parameter der Kurssuche und wendet sie auf eine Kurs-Query an.
 */
final class CourseFilter
{
    public function __construct(
        public readonly ?string $q = null,
        public readonly ?string $sport = null,
        public readonly ?string $kategorie = null,
        public readonly ?int $ort = null,
        public readonly ?int $alter = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $text = function (string $key) use ($request): ?string {
            $value = $request->query($key);
            if (! is_string($value)) {
                return null;
            }
            $value = mb_substr(trim($value), 0, 100);

            return $value === '' ? null : $value;
        };
        $int = function (string $key, int $max) use ($request): ?int {
            $value = $request->query($key);

            return is_string($value) && ctype_digit($value) && (int) $value <= $max ? (int) $value : null;
        };

        return new self($text('q'), $text('sport'), $text('kategorie'), $int('ort', PHP_INT_MAX), $int('alter', 99));
    }

    public function isActive(): bool
    {
        return $this->q !== null || $this->sport !== null || $this->kategorie !== null || $this->ort !== null || $this->alter !== null;
    }

    /**
     * @param  Builder<Course>  $query
     * @return Builder<Course>
     */
    public function apply(Builder $query): Builder
    {
        $upcoming = fn (Builder $q) => $q->whereDate('starts_on', '>=', today());

        return $query
            ->when($this->q, function (Builder $query, string $q) use ($upcoming) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%';
                // Titel, Kurztext und Kategorien in allen Sprachen durchsuchen.
                $query->where(function (Builder $w) use ($like, $upcoming) {
                    TranslatedQuery::whereLike($w, 'title', $like);
                    TranslatedQuery::whereLike($w, 'summary', $like);
                    $w->orWhereHas('category', function (Builder $c) use ($like) {
                        TranslatedQuery::whereLike($c, 'name', $like, 'and');
                        $c->orWhereHas('parent', fn (Builder $p) => TranslatedQuery::whereLike($p, 'name', $like, 'and'));
                    })
                        ->orWhereHas('dates', fn (Builder $d) => $upcoming($d)->whereHas('location', fn (Builder $l) => $l
                            ->where('name', 'like', $like)->orWhere('city', 'like', $like)->orWhere('zip_code', 'like', $like)));
                });
            })
            ->when($this->sport, fn (Builder $query, string $slug) => $query
                ->whereHas('category.sport', fn (Builder $s) => $s->where('slug', $slug)))
            ->when($this->kategorie, fn (Builder $query, string $slug) => $query
                ->whereHas('category', fn (Builder $c) => $c->where('slug', $slug)
                    ->orWhereHas('parent', fn (Builder $p) => $p->where('slug', $slug))))
            ->when($this->ort, fn (Builder $query, int $ort) => $query
                ->whereHas('dates', fn (Builder $d) => $upcoming($d)->where('location_id', $ort)))
            ->when($this->alter !== null, fn (Builder $query) => $query
                ->where(fn (Builder $w) => $w->whereNull('age_min')->orWhere('age_min', '<=', $this->alter))
                ->where(fn (Builder $w) => $w->whereNull('age_max')->orWhere('age_max', '>=', $this->alter)));
    }
}
