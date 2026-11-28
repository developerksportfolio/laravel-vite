<?php

namespace App\Models;

use Database\Factories\TrainerPayoutFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $trainer_id
 * @property Carbon $paid_on
 * @property int $amount_cents
 * @property string|null $method
 * @property string|null $note
 * @property int|null $created_by
 * @property-read Trainer $trainer
 */
class TrainerPayout extends Model
{
    /** @use HasFactory<TrainerPayoutFactory> */
    use HasFactory;

    protected $fillable = ['paid_on', 'amount_cents', 'method', 'note'];

    protected function casts(): array
    {
        return ['paid_on' => 'date', 'amount_cents' => 'integer'];
    }

    /**
     * @return BelongsTo<Trainer, $this>
     */
    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class);
    }
}
