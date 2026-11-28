<?php

namespace App\Models;

use App\Enums\PaymentType;
use Database\Factories\BookingPaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Ein Eintrag im Zahlungsjournal einer Buchung.
 *
 * @property int $id
 * @property int $booking_id
 * @property PaymentType $type
 * @property int $amount_cents
 * @property string|null $method
 * @property Carbon $booked_on
 * @property string|null $note
 * @property int|null $created_by
 * @property-read Booking $booking
 * @property-read User|null $author
 */
class BookingPayment extends Model
{
    /** @use HasFactory<BookingPaymentFactory> */
    use HasFactory;

    protected $fillable = ['type', 'amount_cents', 'method', 'booked_on', 'note'];

    protected function casts(): array
    {
        return [
            'type' => PaymentType::class,
            'amount_cents' => 'integer',
            'booked_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Booking, $this>
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
