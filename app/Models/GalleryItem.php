<?php

namespace App\Models;

use App\Enums\GalleryItemType;
use App\Models\Concerns\HasTranslatedContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $gallery_id
 * @property GalleryItemType $type
 * @property string|null $path
 * @property string|null $url
 * @property string|null $caption
 * @property int $sort_order
 */
class GalleryItem extends Model
{
    use HasTranslatedContent;

    /** @var list<string> */
    public array $translatable = ['caption'];

    protected $fillable = ['type', 'path', 'url', 'caption', 'sort_order'];

    protected function casts(): array
    {
        return ['type' => GalleryItemType::class, 'sort_order' => 'integer'];
    }

    /**
     * @return BelongsTo<Gallery, $this>
     */
    public function gallery(): BelongsTo
    {
        return $this->belongsTo(Gallery::class);
    }
}
