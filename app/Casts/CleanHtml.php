<?php

namespace App\Casts;

use App\Support\Html;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Bereinigt HTML beim Setzen (gegen XSS) – unabhängig davon, ob es aus Import, Seeder oder Admin kommt.
 *
 * @implements CastsAttributes<string|null, string|null>
 */
class CleanHtml implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        // Auch beim Lesen bereinigen – schützt vor Inhalten, die per Roh-SQL in die DB gelangt sind.
        return $this->clean($value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $this->clean($value);
    }

    private function clean(mixed $value): ?string
    {
        return Html::clean($value);
    }
}
