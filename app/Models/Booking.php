<?php

namespace App\Models;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property int $course_date_id
 * @property int $participant_id
 * @property BookingStatus $status
 * @property BookingSource $source
 * @property int|null $price_cents
 * @property int|null $waitlist_position
 * @property Carbon|null $terms_accepted_at
 * @property Carbon|null $cancelled_at
 * @property string|null $note
 * @property-read Participant $participant
 * @property-read CourseDate $courseDate
 * @property-read Collection<int, BookingPayment> $payments
 */
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    protected $fillable = ['course_date_id', 'participant_id', 'status', 'source', 'price_cents', 'waitlist_position', 'terms_accepted_at', 'cancelled_at', 'note'];

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'source' => BookingSource::class,
            'price_cents' => 'integer',
            'waitlist_position' => 'integer',
            'terms_accepted_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Participant, $this>
     */
    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    /**
     * @return BelongsTo<CourseDate, $this>
     */
    public function courseDate(): BelongsTo
    {
        return $this->belongsTo(CourseDate::class);
    }

    /**
     * @return HasMany<BookingPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(BookingPayment::class)->orderBy('booked_on')->orderBy('id');
    }

    /**
     * @return HasMany<VoucherRedemption, $this>
     */
    public function redemptions(): HasMany
    {
        return $this->hasMany(VoucherRedemption::class);
    }

    /** Forderung: Preis (nur bei bestätigtem Platz) plus Gebühren. */
    public function dueCents(): int
    {
        $price = $this->status === BookingStatus::Confirmed ? (int) $this->price_cents : 0;

        return $price + (int) $this->payments->filter(fn (BookingPayment $p) => $p->type->isCharge())->sum('amount_cents');
    }

    /** Beglichen: Zahlungen plus Gutschriften. */
    public function paidCents(): int
    {
        return (int) $this->payments->reject(fn (BookingPayment $p) => $p->type->isCharge())->sum('amount_cents');
    }

    public function openCents(): int
    {
        return max(0, $this->dueCents() - $this->paidCents());
    }

    /** Überzahlung (Guthaben der Kundin bzw. des Kunden). */
    public function creditBalanceCents(): int
    {
        return max(0, $this->paidCents() - $this->dueCents());
    }

    public function paymentStatus(): PaymentStatus
    {
        $due = $this->dueCents();
        $paid = $this->paidCents();

        return match (true) {
            $due === 0 && $paid === 0 => PaymentStatus::None,
            $paid >= $due => PaymentStatus::Paid,
            $paid > 0 => PaymentStatus::Partial,
            default => PaymentStatus::Open,
        };
    }

    /**
     * Hängt die Summen fees_cents (Gebühren) und paid_cents (Zahlungen + Gutschriften) an.
     *
     * @param  Builder<Booking>  $query
     * @return Builder<Booking>
     */
    public function scopeWithOpenAmount(Builder $query): Builder
    {
        if ($query->getQuery()->columns === null) {
            $query->select('bookings.*');
        }

        return $query
            ->selectSub(self::paymentSum(PaymentType::chargeValues()), 'fees_cents')
            ->selectSub(self::paymentSum(PaymentType::settlementValues()), 'paid_cents');
    }

    /**
     * Nur Buchungen mit offenem Betrag – gleiche Regel wie openCents(), in SQL gerechnet.
     *
     * @param  Builder<Booking>  $query
     * @return Builder<Booking>
     */
    public function scopeWhereOpen(Builder $query): Builder
    {
        $fees = self::paymentSum(PaymentType::chargeValues());
        $paid = self::paymentSum(PaymentType::settlementValues());

        return $query->whereRaw(
            "(CASE WHEN bookings.status = ? THEN COALESCE(bookings.price_cents, 0) ELSE 0 END) + ({$fees->toSql()}) > ({$paid->toSql()})",
            [BookingStatus::Confirmed->value, ...$fees->getBindings(), ...$paid->getBindings()],
        );
    }

    /**
     * @param  list<string>  $types
     */
    private static function paymentSum(array $types): \Illuminate\Database\Query\Builder
    {
        return DB::table('booking_payments')
            ->selectRaw('COALESCE(SUM(amount_cents), 0)')
            ->whereColumn('booking_payments.booking_id', 'bookings.id')
            ->whereIn('booking_payments.type', $types);
    }

    public function isCancellableOnline(): bool
    {
        return in_array($this->status, [BookingStatus::Confirmed, BookingStatus::Waitlist], true)
            && today()->lt($this->courseDate->cancellationDeadline());
    }
}
