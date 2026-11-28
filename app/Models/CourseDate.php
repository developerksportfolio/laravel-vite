<?php

namespace App\Models;

use App\Enums\Availability;
use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Models\Concerns\HasTranslatedContent;
use Database\Factories\CourseDateFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Ein konkreter Termin (Kursdurchgang) eines Kurses.
 *
 * @property int $id
 * @property int $course_id
 * @property int|null $location_id
 * @property int|null $trainer_id
 * @property Carbon $starts_on
 * @property Carbon|null $ends_on
 * @property Carbon|null $cancel_until
 * @property int|null $weekday
 * @property string|null $time_from
 * @property string|null $time_to
 * @property int|null $price_cents
 * @property int $capacity
 * @property int $extra_capacity
 * @property int $waitlist_capacity
 * @property bool $is_bookable_online
 * @property bool $auto_advance_waitlist
 * @property int|null $units
 * @property string|null $info
 * @property string|null $admin_note
 * @property-read string|null $weekday_name
 * @property-read Course $course
 * @property-read Location|null $location
 * @property-read Trainer|null $trainer
 * @property-read int|null $confirmed_count
 * @property-read int|null $confirmed_online_count
 * @property-read int|null $waitlist_count
 */
class CourseDate extends Model
{
    use HasTranslatedContent;

    /** @var list<string> */
    public array $translatable = ['info'];

    /** @use HasFactory<CourseDateFactory> */
    use HasFactory;

    public const WEEKDAYS = [1 => 'Montag', 2 => 'Dienstag', 3 => 'Mittwoch', 4 => 'Donnerstag', 5 => 'Freitag', 6 => 'Samstag', 7 => 'Sonntag'];

    protected $fillable = [
        'course_id', 'location_id', 'trainer_id', 'starts_on', 'ends_on', 'cancel_until', 'weekday',
        'time_from', 'time_to', 'price_cents', 'capacity', 'extra_capacity', 'waitlist_capacity',
        'is_bookable_online', 'auto_advance_waitlist', 'units', 'info', 'admin_note',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'cancel_until' => 'date',
            'weekday' => 'integer',
            'price_cents' => 'integer',
            'capacity' => 'integer',
            'extra_capacity' => 'integer',
            'waitlist_capacity' => 'integer',
            'is_bookable_online' => 'boolean',
            'auto_advance_waitlist' => 'boolean',
            'units' => 'integer',
        ];
    }

    /**
     * @param  Builder<CourseDate>  $query
     * @return Builder<CourseDate>
     */
    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->whereDate('starts_on', '>=', today());
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function weekdayName(): Attribute
    {
        // In der aktuellen Sprache (2024-01-01 war ein Montag); WEEKDAYS bleibt die deutsche Liste für den Altdaten-Import.
        return Attribute::get(fn (): ?string => isset(self::WEEKDAYS[$this->weekday])
            ? Carbon::create(2024, 1, $this->weekday)->locale(app()->getLocale())->isoFormat('dddd')
            : null);
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return BelongsTo<Location, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * @return BelongsTo<Trainer, $this>
     */
    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class);
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Lädt belegte Plätze und Wartelisten-Anzahl in einer Abfrage (gegen N+1).
     *
     * @param  Builder<CourseDate>  $query
     * @return Builder<CourseDate>
     */
    public function scopeWithBookingCounts(Builder $query): Builder
    {
        return $query->withCount([
            'bookings as confirmed_count' => fn (Builder $q) => $q->where('status', BookingStatus::Confirmed->value),
            'bookings as confirmed_online_count' => fn (Builder $q) => $q->where('status', BookingStatus::Confirmed->value)
                ->where('source', BookingSource::Online->value),
            'bookings as waitlist_count' => fn (Builder $q) => $q->where('status', BookingStatus::Waitlist->value),
        ]);
    }

    public function confirmedCount(): int
    {
        return (int) ($this->confirmed_count ?? $this->bookings()->where('status', BookingStatus::Confirmed->value)->count());
    }

    public function confirmedOnlineCount(): int
    {
        return (int) ($this->confirmed_online_count ?? $this->bookings()
            ->where('status', BookingStatus::Confirmed->value)
            ->where('source', BookingSource::Online->value)
            ->count());
    }

    public function waitlistCount(): int
    {
        return (int) ($this->waitlist_count ?? $this->bookings()->where('status', BookingStatus::Waitlist->value)->count());
    }

    /**
     * Online buchbare Plätze: Kapazität ohne die für Vor-Ort/Admin zurückgehaltenen Zusatzplätze (wie im Altsystem).
     */
    public function onlineCapacity(): int
    {
        return max(0, $this->capacity - $this->extra_capacity);
    }

    /**
     * Freie Online-Plätze. Admin-Buchungen belegen zuerst die Zusatzplätze, darüber hinaus das Online-Kontingent.
     */
    public function freeSpots(): int
    {
        $occupied = max($this->confirmedOnlineCount(), $this->confirmedCount() - $this->extra_capacity);

        return max(0, $this->onlineCapacity() - $occupied);
    }

    /**
     * Freie Plätze für neue Buchungen: 0, solange jemand auf der Warteliste steht
     * (Wartende werden nie überholt – auch nicht bei pausiertem Nachrücken).
     */
    public function freeSpotsForNewcomers(): int
    {
        return $this->waitlistCount() > 0 ? 0 : $this->freeSpots();
    }

    public function availability(): Availability
    {
        $capacity = $this->onlineCapacity();

        return Availability::for($capacity, $capacity - $this->freeSpotsForNewcomers(), $this->waitlist_capacity, $this->waitlistCount());
    }

    /**
     * Sperrt den Termin für Platzvergaben (SELECT … FOR UPDATE).
     *
     * Regel: muss das ERSTE Statement der Transaktion sein. Bei MariaDB (REPEATABLE READ) entsteht
     * der Lese-Snapshot mit dem ersten normalen SELECT – nur wenn die Sperre vorher kommt, sehen die
     * folgenden Zählungen alle von parallelen Transaktionen bereits bestätigten Buchungen.
     */
    public static function lockForBooking(int $id): self
    {
        return static::query()->whereKey($id)->lockForUpdate()->firstOrFail();
    }

    /**
     * Online-Storno ist möglich, solange heute vor diesem Datum liegt.
     */
    /**
     * Dauer einer Einheit in Stunden ("0.75" für 45 Minuten), null ohne Uhrzeiten.
     */
    public function hoursPerUnit(): ?string
    {
        if (! $this->time_from || ! $this->time_to) {
            return null;
        }
        $minutes = Carbon::parse($this->time_from)->diffInMinutes(Carbon::parse($this->time_to), false);

        return $minutes > 0 ? number_format($minutes / 60, 2, '.', '') : null;
    }

    public function cancellationDeadline(): Carbon
    {
        return $this->cancel_until ?? $this->starts_on;
    }

    public function canBookOnline(): bool
    {
        return $this->is_bookable_online
            && $this->starts_on->greaterThanOrEqualTo(today())
            && $this->availability() !== Availability::Full;
    }
}
