<?php

namespace App\Models;

use App\Enums\PostType;
use App\Models\Concerns\HasLocaleVisibility;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\HasTranslatedContent;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * News, Events und Jobs.
 *
 * @property int $id
 * @property PostType $type
 * @property string $title
 * @property string $slug
 * @property string|null $body
 * @property string|null $image_path
 * @property Carbon $published_on
 * @property bool $is_published
 * @property Carbon|null $publish_at
 */
class Post extends Model
{
    use HasLocaleVisibility;
    use HasTranslatedContent;

    /** @var list<string> */
    public array $translatable = ['title', 'body'];

    /** @var list<string> */
    protected array $translatableHtml = ['body'];

    /** @use HasFactory<PostFactory> */
    use HasFactory, HasSlug;

    /** @var array<string, mixed> */
    protected $attributes = ['is_published' => true];

    protected $fillable = ['type', 'title', 'slug', 'body', 'image_path', 'published_on', 'is_published', 'publish_at', 'locales'];

    protected function casts(): array
    {
        return [
            'type' => PostType::class,
            'published_on' => 'date',
            'is_published' => 'boolean',
            'publish_at' => 'datetime',
        ];
    }

    /**
     * Veröffentlicht und (falls geplant) bereits fällig.
     *
     * @param  Builder<Post>  $query
     * @return Builder<Post>
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->where(fn (Builder $q) => $q->whereNull('publish_at')->orWhere('publish_at', '<=', now()));
    }

    public function isVisible(): bool
    {
        return $this->is_published && ($this->publish_at === null || $this->publish_at->lte(now()));
    }

    /**
     * @param  Builder<Post>  $query
     * @return Builder<Post>
     */
    public function scopeOfType(Builder $query, PostType $type): Builder
    {
        return $query->where('type', $type->value);
    }

    /**
     * @param  Builder<Post>  $query
     * @return Builder<Post>
     */
    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('published_on')->orderByDesc('id');
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    protected function slugScope(Builder $query): Builder
    {
        return $query->where('type', $this->type->value);
    }
}
