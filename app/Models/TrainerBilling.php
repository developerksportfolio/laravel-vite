<?php

namespace App\Models;

use App\Enums\BillingStatus;
use Database\Factories\TrainerBillingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Abrechnung eines Trainers für einen Termin und Monat.
 *
 * @property int $id
 * @property int $trainer_id
 * @property int|null $course_date_id
 * @property string $period
 * @property int $units
 * @property string $hours_per_unit
 * @property int $hourly_wage_cents
 * @property string $value_factor
 * @property int $amount_cents
 * @property BillingStatus $status
 * @property string|null $note
 * @property string|null $review_note
 * @property Carbon|null $submitted_at
 * @property Carbon|null $approved_at
 * @property int|null $approved_by
 * @property-read Trainer $trainer
 * @property-read CourseDate|null $courseDate
 */
class TrainerBilling extends Model
{
    /** @use HasFactory<TrainerBillingFactory> */
    use HasFactory;

    protected $fillable = ['course_date_id', 'period', 'units', 'hours_per_unit', 'note'];

    protected function casts(): array
    {
        return [
            'units' => 'integer',
            'hours_per_unit' => 'decimal:2',
            'hourly_wage_cents' => 'integer',
            'value_factor' => 'decimal:2',
            'amount_cents' => 'integer',
            'status' => BillingStatus::class,
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    /**
     * Stundenlohn × Wertfaktor × Stunden je Einheit × Einheiten, auf Cent gerundet (wie im Altbestand).
     */
    public static function calculate(int $wageCents, string $valueFactor, string $hoursPerUnit, int $units): int
    {
        $exact = bcmul(bcmul(bcmul((string) $wageCents, $valueFactor, 6), $hoursPerUnit, 6), (string) $units, 6);

        return (int) round((float) $exact);
    }

    public function recalculate(): void
    {
        $this->amount_cents = self::calculate($this->hourly_wage_cents, (string) $this->value_factor, (string) $this->hours_per_unit, $this->units);
    }

    public function isLocked(): bool
    {
        return $this->status === BillingStatus::Approved;
    }

    /**
     * @return BelongsTo<Trainer, $this>
     */
    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class);
    }

    /**
     * @return BelongsTo<CourseDate, $this>
     */
    public function courseDate(): BelongsTo
    {
        return $this->belongsTo(CourseDate::class);
    }
}
