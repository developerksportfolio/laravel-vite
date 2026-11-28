<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Erzeugt beim Anlegen einen eindeutigen Slug aus slugSource() (Standard: title).
 *
 * @mixin Model
 */
trait HasSlug
{
    public static function bootHasSlug(): void
    {
        static::creating(function (self $model): void {
            if (blank($model->getAttribute('slug'))) {
                $model->setAttribute('slug', $model->uniqueSlug());
            }
        });
    }

    protected function slugSource(): string
    {
        // Immer aus dem deutschen Text – unabhängig von der Sprache, in der der Admin arbeitet.
        return (string) $this->german('title');
    }

    /**
     * Eindeutigkeitsbereich – kann z. B. auf einen Typ eingeschränkt werden.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    protected function slugScope(Builder $query): Builder
    {
        return $query;
    }

    protected function uniqueSlug(): string
    {
        $base = Str::slug($this->slugSource(), language: 'de') ?: 'eintrag';
        $slug = $base;
        $i = 2;

        while ($this->slugScope(static::query()->where('slug', $slug))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
