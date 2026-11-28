<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Suche und Sortierung über übersetzte JSON-Spalten ({"de": …, "en": …, "sq": …}).
 */
final class TranslatedQuery
{
    /**
     * Sucht per LIKE in allen Sprachen eines Feldes (nicht in den JSON-Schlüsseln).
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     */
    public static function whereLike(Builder $query, string $column, string $like, string $boolean = 'or'): void
    {
        // JSON-Werte vergleicht MariaDB binär (Groß/Klein zählt) – daher beide Seiten klein.
        $grammar = $query->getQuery()->getGrammar();
        $table = $query->getModel()->getTable();
        $query->where(function (Builder $q) use ($grammar, $table, $column, $like) {
            foreach (Locale::SUPPORTED as $locale) {
                $q->orWhereRaw('LOWER('.$grammar->wrap("{$table}.{$column}->{$locale}").') LIKE ?', [mb_strtolower($like)]);
            }
        }, boolean: $boolean);
    }

    /**
     * Sortiert nach dem Text der aktiven Sprache, leer → Deutsch.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function orderBy(Builder $query, string $column, string $direction = 'asc'): Builder
    {
        $grammar = $query->getQuery()->getGrammar();
        $table = $query->getModel()->getTable();
        $path = fn (string $locale) => $grammar->wrap("{$table}.{$column}->{$locale}");
        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';
        $locale = app()->getLocale();

        // JSON-Werte haben binäre Sortierung (Groß/Klein, Umlaute hinter Z) – wie vorher nach Sprachregeln sortieren.
        return $query->orderByRaw("COALESCE(NULLIF({$path($locale)}, ''), {$path(Locale::DEFAULT)}) COLLATE utf8mb4_unicode_ci {$direction}");
    }

    /**
     * Ersatz für pluck($column, 'id') – pluck würde das rohe JSON liefern.
     *
     * @param  iterable<Model>  $models
     * @return array<int|string, string>
     */
    public static function options(iterable $models, string $column = 'title'): array
    {
        $options = [];
        foreach ($models as $model) {
            $options[$model->getKey()] = (string) $model->getAttribute($column);
        }

        return $options;
    }
}
