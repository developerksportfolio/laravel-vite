<?php

namespace App\Models;

use App\Models\Concerns\HasLocaleVisibility;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\HasTranslatedContent;
use Database\Factories\VoucherTemplateFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string|null $description
 * @property string|null $image_path
 * @property list<int> $values
 * @property int|null $course_id
 * @property bool $is_published
 * @property int $sort_order
 * @property-read Course|null $course
 */
class VoucherTemplate extends Model
{
    use HasLocaleVisibility;
    use HasTranslatedContent;

    /** @var list<string> */
    public array $translatable = ['title', 'description'];

    /** @var list<string> */
    protected array $translatableHtml = ['description'];

    /** @use HasFactory<VoucherTemplateFactory> */
    use HasFactory, HasSlug;

    protected $fillable = ['title', 'slug', 'description', 'values', 'course_id', 'is_published', 'sort_order', 'locales'];

    protected $attributes = ['is_published' => true];

    protected function casts(): array
    {
        return [
            'values' => 'array',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @param  Builder<VoucherTemplate>  $query
     * @return Builder<VoucherTemplate>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return HasMany<Voucher, $this>
     */
    public function vouchers(): HasMany
    {
        return $this->hasMany(Voucher::class);
    }
}
