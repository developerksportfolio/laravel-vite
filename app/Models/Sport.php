<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use App\Models\Concerns\HasTranslatedContent;
use Database\Factories\SportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property int $sort_order
 */
class Sport extends Model
{
    use HasTranslatedContent;

    /** @var list<string> */
    public array $translatable = ['name'];

    /** @use HasFactory<SportFactory> */
    use HasFactory, HasSlug;

    protected $fillable = ['name', 'slug', 'sort_order'];

    protected function slugSource(): string
    {
        return (string) $this->german('name');
    }
}
