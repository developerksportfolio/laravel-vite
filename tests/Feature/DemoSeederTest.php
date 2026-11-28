<?php

use App\Enums\Availability;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Category;
use App\Models\Course;
use App\Models\CourseDate;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Models\NewsletterSubscriber;
use App\Models\Page;
use App\Models\Post;
use App\Models\Sport;
use App\Models\Trainer;
use App\Models\TrainerBilling;
use App\Models\TrainerPayout;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherRedemption;
use App\Models\VoucherTemplate;
use Database\Seeders\DemoSeeder;

it('füllt die Plattform mit realistischen Demo-Daten', function () {
    $this->seed(DemoSeeder::class);

    expect(Course::count())->toBe(8)
        ->and(CourseDate::upcoming()->count())->toBe(20)
        ->and(Page::count())->toBe(7)
        ->and(Trainer::whereNotNull('user_id')->count())->toBeGreaterThanOrEqual(1);

    $states = CourseDate::withBookingCounts()->get()->map(fn ($d) => $d->availability())->countBy(fn ($a) => $a->value);
    foreach (Availability::cases() as $a) {
        expect($states[$a->value] ?? 0)->toBeGreaterThanOrEqual(2);
    }
});

it('erzeugt konsistente Wartelisten', function () {
    $this->seed(DemoSeeder::class);

    CourseDate::with('bookings')->get()->each(function ($d) {
        $positions = $d->bookings->where('status', BookingStatus::Waitlist)->pluck('waitlist_position')->sort()->values()->all();
        expect($positions)->toBe($positions ? range(1, count($positions)) : [])
            ->and($d->confirmedCount())->toBeLessThanOrEqual($d->capacity);
    });
});

it('gibt dem Demo-Kunden Kinder und Buchungen', function () {
    $this->seed(DemoSeeder::class);

    $kunde = User::where('email', 'kunde@example.test')->first();
    expect($kunde)->not->toBeNull()
        ->and($kunde->participants()->where('is_account_holder', false)->count())->toBe(2)
        ->and(Booking::whereIn('participant_id', $kunde->participants()->pluck('id'))->count())->toBe(2);
});

it('legt Demo-Zahlungen in allen Zahlungsständen an, ohne sie beim erneuten Seeden zu verdoppeln', function () {
    $this->seed(DemoSeeder::class);

    $states = Booking::with('payments')->get()->map(fn (Booking $b) => $b->paymentStatus()->value)->unique()->sort()->values()->all();
    expect($states)->toContain('open', 'partial', 'paid')
        ->and(BookingPayment::where('type', 'cancellation_fee')->exists())->toBeTrue()
        ->and(Booking::whereNull('price_cents')->whereHas('courseDate', fn ($q) => $q->whereNotNull('price_cents'))->exists())->toBeFalse();

    $before = [CourseDate::count(), Booking::count(), BookingPayment::count()];
    $this->seed(DemoSeeder::class);
    expect([CourseDate::count(), Booking::count(), BookingPayment::count()])->toBe($before);
});

it('gibt dem Demo-Trainer Abrechnungen in allen Status, ohne sie beim erneuten Seeden zu verdoppeln', function () {
    $this->seed(DemoSeeder::class);

    $trainer = User::where('email', 'trainer@example.test')->sole()->trainer;
    expect($trainer)->not->toBeNull()
        ->and($trainer->hourly_wage_cents)->toBe(2850)
        ->and($trainer->billings()->pluck('status')->map->value->sort()->values()->all())->toBe(['approved', 'draft', 'submitted'])
        ->and($trainer->payouts()->count())->toBe(1)
        ->and(Trainer::whereNull('hourly_wage_cents')->exists())->toBeFalse();

    $before = [TrainerBilling::count(), TrainerPayout::count()];
    $this->seed(DemoSeeder::class);
    expect([TrainerBilling::count(), TrainerPayout::count()])->toBe($before);
});

it('legt Demo-Gutscheine und -Abonnenten an, ohne sie beim erneuten Seeden zu verdoppeln', function () {
    $this->seed(DemoSeeder::class);

    $kunde = User::where('email', 'kunde@example.test')->sole();
    $states = Voucher::where('buyer_id', $kunde->id)->pluck('status')->map->value->sort()->values()->all();
    expect(VoucherTemplate::published()->count())->toBe(2)
        ->and($states)->toBe(['active', 'active', 'requested'])
        ->and(VoucherRedemption::count())->toBe(1)
        ->and(NewsletterSubscriber::active()->count())->toBe(3)
        ->and(NewsletterSubscriber::pending()->count())->toBe(1);

    $before = [Voucher::count(), VoucherRedemption::count(), NewsletterSubscriber::count(), BookingPayment::count()];
    $this->seed(DemoSeeder::class);
    expect([Voucher::count(), VoucherRedemption::count(), NewsletterSubscriber::count(), BookingPayment::count()])->toBe($before);
});

it('legt bei Wartelisten-Buchungen keine Demo-Zahlungen an und räumt alte auf', function () {
    $this->seed(DemoSeeder::class);

    $waitlistWithPayments = fn () => Booking::where('status', BookingStatus::Waitlist->value)
        ->whereHas('payments', fn ($q) => $q->where('type', 'payment'))->count();
    expect($waitlistWithPayments())->toBe(0);

    // Altbestand aus früheren Seeder-Läufen: Zahlung (ohne Ersteller) an einer Wartelisten-Buchung.
    $w = Booking::where('status', BookingStatus::Waitlist->value)->firstOrFail();
    $old = new BookingPayment(['type' => 'payment', 'amount_cents' => 5000, 'method' => 'Bar', 'booked_on' => today()]);
    $old->booking_id = $w->id;
    $old->save();
    $team = new BookingPayment(['type' => 'payment', 'amount_cents' => 1000, 'method' => 'Bar', 'booked_on' => today()]);
    $team->booking_id = $w->id;
    $team->created_by = User::factory()->admin()->create()->id;
    $team->save();

    $this->seed(DemoSeeder::class);

    expect($old->fresh())->toBeNull()->and($team->fresh())->not->toBeNull();
});

it('legt Beispiel-Übersetzungen an, ohne Inhalte beim erneuten Seeden zu verdoppeln', function () {
    $this->seed(DemoSeeder::class);
    $counts = [Post::count(), Sport::count(), Category::count(), Gallery::count()];

    $this->get('/en/about-us')->assertOk()->assertSee('About us')->assertSee('We get people moving');
    $this->get('/sq')->assertSee('Gjej kursin tënd.');
    $this->get('/en/events')->assertDontSee('Sommerfest');
    $this->get('/sq/ngjarjet')->assertSee('Festa e verës');

    $this->seed(DemoSeeder::class);
    expect([Post::count(), Sport::count(), Category::count(), Gallery::count()])->toBe($counts);
});

it('übersetzt alle Demo-Inhalte ins Englische und Albanische', function () {
    $this->seed(DemoSeeder::class);

    $fehlend = [];
    $pruefe = function ($models, array $fields) use (&$fehlend) {
        foreach ($models as $m) {
            foreach ($fields as $f) {
                if (filled($m->german($f))) {
                    foreach (['en', 'sq'] as $l) {
                        if (blank($m->getTranslation($f, $l, false))) {
                            $fehlend[] = class_basename($m)."#{$m->id}.{$f}.{$l} ({$m->german($f)})";
                        }
                    }
                }
            }
        }
    };
    $pruefe(Course::all(), ['title', 'summary', 'description', 'goal', 'requirements', 'age_group', 'duration']);
    $pruefe(Page::all(), ['title', 'body']);
    $pruefe(Category::all(), ['name']);
    $pruefe(Sport::all(), ['name']);
    $pruefe(Post::all(), ['title', 'body']);
    $pruefe(Gallery::all(), ['title']);
    $pruefe(GalleryItem::all(), ['caption']);
    $pruefe(VoucherTemplate::all(), ['title', 'description']);

    expect($fehlend)->toBe([]);
    $this->get('/en')->assertSee('Find your course.')->assertSee('Book courses – quick &amp; easy', false);
});
