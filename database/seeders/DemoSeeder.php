<?php

namespace Database\Seeders;

use App\Actions\Vouchers\ActivateVoucher;
use App\Actions\Vouchers\RedeemVoucher;
use App\Enums\BillingStatus;
use App\Enums\BookingStatus;
use App\Enums\PaymentType;
use App\Enums\PostType;
use App\Enums\Role;
use App\Enums\VoucherSource;
use App\Enums\VoucherStatus;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Category;
use App\Models\Course;
use App\Models\CourseDate;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Models\Location;
use App\Models\NewsletterSubscriber;
use App\Models\Page;
use App\Models\Participant;
use App\Models\Post;
use App\Models\Sport;
use App\Models\Trainer;
use App\Models\TrainerBilling;
use App\Models\TrainerPayout;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherTemplate;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Realistische Demo-Daten für Portfolio und lokale Entwicklung.
 * Deterministisch: gleiche Daten bei jedem Lauf (Termine relativ zu heute).
 */
class DemoSeeder extends Seeder
{
    /**
     * Zielzustände der 20 Termine: [Kapazität, bestätigt, Wartelisten-Kapazität, auf Warteliste].
     */
    private const DATE_PLAN = [
        // frei
        [12, 3, 5, 0], [12, 3, 5, 0], [14, 4, 5, 0], [12, 2, 5, 0], [10, 3, 3, 0], [12, 3, 5, 0],
        // fast voll
        [10, 8, 5, 0], [10, 8, 5, 0], [12, 10, 5, 0], [8, 6, 3, 0], [10, 8, 5, 0],
        // Warteliste
        [8, 8, 5, 2], [8, 8, 5, 1], [10, 10, 5, 3], [8, 8, 4, 2], [6, 6, 5, 2],
        // ausgebucht
        [6, 6, 3, 3], [8, 8, 0, 0], [6, 6, 2, 2], [8, 8, 0, 0],
    ];

    public function run(Settings $settings): void
    {
        fake()->seed(2026);

        $this->settings($settings);
        $this->pages();
        $this->posts();
        $this->galleries();

        $locations = $this->locations();
        $courses = $this->courses();
        $trainers = $this->trainers();
        [$pool, $demoChildren] = $this->customers();

        $dates = $this->courseDates($courses, $locations, $trainers);
        $this->bookings($dates, $pool, $demoChildren);
        $this->payroll($trainers, $dates);
        $this->vouchers($courses);
        $this->subscribers();
        $this->translations($settings);
    }

    /**
     * Englische und albanische Übersetzungen aller Demo-Inhalte (Daten in data/demo-translations.php)
     * – und ein Event, das auf Englisch ausgeblendet ist (zeigt die Sichtbarkeit je Sprache).
     */
    private function translations(Settings $settings): void
    {
        $data = require __DIR__.'/data/demo-translations.php';

        foreach ($data['settings'] as $key => $byLocale) {
            foreach ($byLocale as $locale => $value) {
                $settings->set("{$key}.{$locale}", $value);
            }
        }

        $apply = function (?Model $model, array $fields): void {
            if ($model !== null && ! method_exists($model, 'setTranslation')) {
                return;
            }
            if (! $model) {
                return;
            }
            foreach ($fields as $field => $byLocale) {
                foreach ($byLocale as $locale => $value) {
                    $model->setTranslation($field, $locale, $value);
                }
            }
            $model->save();
        };

        foreach ($data['sports'] as $de => $fields) {
            $apply(Sport::where('name->de', $de)->first(), $fields);
        }
        foreach ($data['categories'] as $de => $fields) {
            $apply(Category::where('name->de', $de)->first(), $fields);
        }
        foreach ($data['courses'] as $de => $fields) {
            $apply(Course::where('title->de', $de)->first(), $fields);
        }
        foreach ($data['pages'] as $slug => $fields) {
            $apply(Page::findBySlug($slug), $fields);
        }
        foreach ($data['posts'] as $de => $fields) {
            $apply(Post::where('title->de', $de)->first(), $fields);
        }
        foreach ($data['galleries'] as $de => $fields) {
            $apply(Gallery::where('title->de', $de)->first(), $fields);
        }
        foreach ($data['captions'] as $de => $byLocale) {
            foreach (GalleryItem::where('caption->de', $de)->get() as $item) {
                $apply($item, ['caption' => $byLocale]);
            }
        }
        foreach ($data['voucher_templates'] as $de => $fields) {
            $apply(VoucherTemplate::where('title->de', $de)->first(), $fields);
        }

        // Nur auf Deutsch und Albanisch – zeigt die Sichtbarkeit je Sprache.
        Post::where('title->de', 'Sommerfest')->first()?->fill(['locales' => ['de', 'sq']])->save();
    }

    /**
     * Zwei Gutschein-Vorlagen; für den Demo-Kunden je ein angefragter, ein aktiver und ein teilweise eingelöster Gutschein.
     *
     * @param  Collection<int, Course>  $courses
     */
    private function vouchers(Collection $courses): void
    {
        $swim = VoucherTemplate::updateOrCreate(['slug' => 'schwimm-gutschein'], [
            'title' => 'Schwimm-Gutschein',
            'description' => '<p>Das perfekte Geschenk für kleine und große Wasserratten – einlösbar für alle Kurse.</p>',
            'values' => [2500, 5000, 10000],
            'course_id' => $courses->first()?->id,
            'is_published' => true,
            'sort_order' => 1,
        ]);
        VoucherTemplate::updateOrCreate(['slug' => 'wellness-gutschein'], [
            'title' => 'Fitness & Yoga',
            'description' => '<p>Zeit für sich: Yoga, Pilates oder Aqua-Fitness.</p>',
            'values' => [3000, 6000],
            'is_published' => true,
            'sort_order' => 2,
        ]);

        $kunde = User::where('email', 'kunde@example.test')->first();
        if (! $kunde || Voucher::where('buyer_id', $kunde->id)->exists()) {
            return;
        }

        $make = function (VoucherStatus $status, int $cents, ?string $recipient) use ($swim, $kunde): Voucher {
            $voucher = new Voucher(['voucher_template_id' => $swim->id, 'value_cents' => $cents, 'buyer_name' => $kunde->name, 'buyer_email' => $kunde->email, 'recipient_name' => $recipient]);
            $voucher->remaining_cents = $cents;
            $voucher->status = VoucherStatus::Requested;
            $voucher->source = VoucherSource::Order;
            $voucher->buyer_id = $kunde->id;
            if ($status === VoucherStatus::Active) {
                ActivateVoucher::activate($voucher, 'Überweisung');
            }
            $voucher->save();

            return $voucher;
        };

        $make(VoucherStatus::Requested, 5000, 'Oma Erika');
        $make(VoucherStatus::Active, 2500, 'Lena');
        $teilweise = $make(VoucherStatus::Active, 10000, null);

        // Teilweise einlösen auf eine bestätigte Buchung mit offenem Betrag (bevorzugt der Demo-Kunde).
        $booking = Booking::with('payments', 'participant')->where('status', BookingStatus::Confirmed->value)->whereNotNull('price_cents')
            ->get()->sortByDesc(fn (Booking $b) => $b->participant->user_id === $kunde->id)
            ->first(fn (Booking $b) => $b->openCents() > 0);
        if ($booking && $teilweise->code) {
            app(RedeemVoucher::class)->handle($teilweise->code, $booking, maxCents: 4000);
        }
    }

    /** Drei bestätigte und eine offene Newsletter-Anmeldung. */
    private function subscribers(): void
    {
        foreach ([['news1@example.test', 'Sabine', true], ['news2@example.test', 'Markus', true], ['kunde@example.test', 'Kunde Test', true], ['offen@example.test', null, false]] as [$email, $name, $confirmed]) {
            $subscriber = NewsletterSubscriber::firstOrNew(['email' => $email]);
            if ($subscriber->exists) {
                continue;
            }
            $subscriber->name = $name;
            $subscriber->token = NewsletterSubscriber::newToken();
            $subscriber->confirmation_sent_at = now()->subDays(3);
            $subscriber->confirmed_at = $confirmed ? now()->subDays(2) : null;
            $subscriber->confirmed_ip = $confirmed ? '127.0.0.1' : null;
            $subscriber->save();
        }
    }

    /**
     * Stundenlöhne für alle Demo-Trainer; für den Demo-Trainer (trainer@example.test) je eine Abrechnung
     * pro Status und eine Auszahlung. Erneutes Seeden legt nichts doppelt an.
     *
     * @param  Collection<int, Trainer>  $trainers
     * @param  Collection<int, CourseDate>  $dates
     */
    private function payroll(Collection $trainers, Collection $dates): void
    {
        foreach ($trainers->values() as $i => $trainer) {
            if ($trainer->hourly_wage_cents === null) {
                $trainer->hourly_wage_cents = [2850, 3000, 2600, 3200][$i % 4];
                $trainer->save();
            }
        }

        $demo = $trainers->first(fn (Trainer $t) => $t->user?->email === 'trainer@example.test');
        if (! $demo) {
            return;
        }
        $own = $dates->where('trainer_id', $demo->id)->values();
        $plan = [
            [BillingStatus::Approved, now()->subMonth()->format('Y-m')],
            [BillingStatus::Submitted, now()->format('Y-m')],
            [BillingStatus::Draft, now()->format('Y-m')],
        ];
        foreach ($plan as $k => [$status, $period]) {
            $date = $own[$k] ?? null;
            if (! $date) {
                continue;
            }
            $billing = TrainerBilling::firstOrNew(['trainer_id' => $demo->id, 'course_date_id' => $date->id, 'period' => $period]);
            if ($billing->exists) {
                continue;
            }
            $billing->fill(['units' => $date->units ?? 8, 'hours_per_unit' => $date->hoursPerUnit() ?? '1.00']);
            $billing->trainer_id = $demo->id;
            $billing->hourly_wage_cents = (int) $demo->hourly_wage_cents;
            $billing->value_factor = '1.00';
            $billing->status = $status;
            $billing->submitted_at = $status === BillingStatus::Draft ? null : now()->subDays(3);
            $billing->approved_at = $status === BillingStatus::Approved ? now()->subDays(20) : null;
            $billing->recalculate();
            $billing->save();
        }

        if (! $demo->payouts()->where('note', 'Demo-Auszahlung')->exists()) {
            $payout = new TrainerPayout(['paid_on' => now()->subDays(10)->toDateString(), 'amount_cents' => 10000, 'method' => 'Überweisung', 'note' => 'Demo-Auszahlung']);
            $payout->trainer_id = $demo->id;
            $payout->save();
        }
    }

    private function settings(Settings $settings): void
    {
        foreach ([
            'site_name' => 'Kursplatz',
            'tagline' => 'Kurse buchen – einfach & schnell',
            'contact_email' => 'hallo@kursplatz.example.test',
            'contact_phone' => '+43 512 123456',
            'contact_address' => 'Musterstraße 1, 6020 Innsbruck',
            'seo_city' => 'Innsbruck, Wien, Salzburg',
            'seo_keywords' => 'Schwimmkurs, Aqua-Fitness, Yoga, Kinderschwimmen',
            'home_text' => '<p>Schwimmen, Fitness, Yoga &amp; mehr – freie Plätze live.</p>',
        ] as $key => $value) {
            $settings->set($key, $value);
        }
    }

    private function pages(): void
    {
        $pages = [
            'ueber-uns' => ['Über uns', '<p>Wir bringen Menschen in Bewegung – vom ersten Schwimmzug bis zur entspannten Yogastunde. Unsere ausgebildeten Trainerinnen und Trainer begleiten Kinder und Erwachsene in kleinen Gruppen.</p>'],
            'agb' => ['AGB', '<h2>Anmeldung</h2><p>Die Anmeldung ist mit der Buchungsbestätigung verbindlich.</p><h2>Stornierung</h2><p>Eine kostenfreie Stornierung ist bis zur angegebenen Storno-Frist möglich.</p>'],
            'impressum' => ['Impressum', '<p><strong>Musterfirma GmbH</strong><br>Musterstraße 1<br>6020 Innsbruck</p><p>E-Mail: hallo@kursplatz.example.test</p>'],
            'datenschutz' => ['Datenschutz', '<p>Wir verarbeiten deine Daten ausschließlich zur Abwicklung deiner Kursbuchungen. Details findest du in dieser Erklärung.</p>'],
            'downloads' => ['Downloads', '<ul><li>Anmeldeformular (PDF)</li><li>Hausordnung Hallenbad (PDF)</li></ul>'],
            'partner' => ['Partner', '<p>Wir arbeiten mit Hallenbädern, Sportvereinen und Gesundheitszentren in der Region zusammen.</p>'],
            'links' => ['Links', '<ul><li><a href="https://www.example.test">Schwimmverband (Beispiel)</a></li></ul>'],
        ];

        foreach ($pages as $slug => [$title, $body]) {
            Page::updateOrCreate(['slug' => $slug], ['title' => $title, 'body' => $body]);
        }
    }

    private function posts(): void
    {
        $posts = [
            [PostType::News, 'Neue Kurse im Frühjahr', -5, 'Ab März starten neue Kinderschwimm- und Yogakurse. Jetzt Plätze sichern!'],
            [PostType::News, 'Online buchen in einer Minute', -12, 'Unsere neue Buchungsplattform zeigt freie Plätze live – inklusive Warteliste.'],
            [PostType::News, 'Trainerteam wächst', -30, 'Wir begrüßen zwei neue Trainerinnen für Aqua-Fitness und Pilates.'],
            [PostType::News, 'Hallenbad West wieder geöffnet', -45, 'Nach der Renovierung finden die Kurse wieder im Hallenbad West statt.'],
            [PostType::Event, 'Schnuppertag im Hallenbad', 14, 'Kostenlos ausprobieren: Kinderschwimmen und Aqua-Fitness zum Kennenlernen.'],
            [PostType::Event, 'Sommerfest', 45, 'Spiele, Musik und Vorführungen unserer Kursgruppen.'],
            [PostType::Event, 'Yoga im Park', 30, 'Offene Yogastunde für alle – bei Schönwetter im Stadtpark.'],
            [PostType::Job, 'Schwimmtrainer:in (Teilzeit)', -3, 'Wir suchen Verstärkung für unsere Kinderschwimmkurse in Innsbruck.'],
        ];

        foreach ($posts as [$type, $title, $days, $text]) {
            $post = Post::where('type', $type)->where('title->de', $title)->first() ?? new Post(['type' => $type, 'title' => $title]);
            $post->fill(['body' => "<p>$text</p>", 'published_on' => now()->addDays($days)->toDateString()])->save();
        }
    }

    private function galleries(): void
    {
        $galleries = [
            ['Sommerfest 2026', -120, ['Begrüßung', 'Staffellauf', 'Kinderturnen', 'Wasserspiele', 'Siegerehrung', 'Abschlussfoto']],
            ['Kinderschwimmen im Hallenbad West', -40, ['Aufwärmen', 'Gleitübung', 'Tauchring', 'Sprung vom Rand', 'Rückenlage', 'Urkunden']],
        ];
        $palette = [['#0e7490', '#67e8f9'], ['#0369a1', '#a5f3fc'], ['#155e75', '#99f6e4'], ['#0f766e', '#bae6fd']];

        foreach ($galleries as $g => [$title, $days, $captions]) {
            $gallery = Gallery::where('title->de', $title)->first() ?? new Gallery(['title' => $title]);
            $gallery->fill(['taken_on' => now()->addDays($days)->toDateString()])->save();
            $gallery->items()->delete();

            foreach ($captions as $n => $caption) {
                [$from, $to] = $palette[($g + $n) % count($palette)];
                $path = "demo/galerie/{$gallery->slug}-".($n + 1).'.svg';
                Storage::disk('public')->put($path, $this->svg($caption, $from, $to));
                $gallery->items()->create(['type' => 'photo', 'path' => $path, 'caption' => $caption, 'sort_order' => $n + 1]);
            }
        }

        Gallery::first()?->items()->create(['type' => 'video', 'url' => 'https://www.example.test/video', 'caption' => 'Rückblick als Video', 'sort_order' => 99]);
    }

    /**
     * Einfache Demo-Grafik (ohne Skripte) als Ersatz für echte Fotos.
     */
    private function svg(string $caption, string $from, string $to): string
    {
        $caption = htmlspecialchars($caption, ENT_XML1);

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="800" height="800" viewBox="0 0 800 800">
  <defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="$from"/><stop offset="1" stop-color="$to"/></linearGradient></defs>
  <rect width="800" height="800" fill="url(#g)"/>
  <circle cx="620" cy="180" r="110" fill="#ffffff" fill-opacity=".18"/>
  <path d="M0 560 Q200 500 400 560 T800 560 V800 H0Z" fill="#ffffff" fill-opacity=".22"/>
  <text x="60" y="720" font-family="system-ui, sans-serif" font-size="56" font-weight="700" fill="#ffffff">$caption</text>
</svg>
SVG;
    }

    /**
     * @return Collection<int, Location>
     */
    private function locations(): Collection
    {
        return collect([
            ['Hallenbad West', 'Hauptstraße 1', '6020', 'Innsbruck'],
            ['Sportzentrum Donau', 'Uferweg 12', '1020', 'Wien'],
            ['Studio Altstadt', 'Getreidegasse 8', '5020', 'Salzburg'],
        ])->map(fn ($l) => Location::updateOrCreate(['name' => $l[0], 'zip_code' => $l[2]], ['street' => $l[1], 'city' => $l[3]]));
    }

    /**
     * @return Collection<int, Course>
     */
    private function courses(): Collection
    {
        $sport = fn (string $name, int $sort) => Sport::where('name->de', $name)->first() ?? Sport::create(['name' => $name, 'sort_order' => $sort]);
        $swim = $sport('Schwimmen', 1);
        $fit = $sport('Fitness', 2);
        $yoga = $sport('Yoga', 3);

        $root = fn (string $name, Sport $sport, int $sort) => Category::whereNull('parent_id')->where('name->de', $name)->first()
            ?? Category::create(['name' => $name, 'parent_id' => null, 'sport_id' => $sport->id, 'sort_order' => $sort]);
        $child = fn (string $name, Category $parent, Sport $sport, int $sort) => Category::where('parent_id', $parent->id)->where('name->de', $name)->first()
            ?? Category::create(['name' => $name, 'parent_id' => $parent->id, 'sport_id' => $sport->id, 'sort_order' => $sort]);

        $swimRoot = $root('Schwimmkurse', $swim, 1);
        $fitRoot = $root('Fitness & Gesundheit', $fit, 2);
        $kids = $child('Kinderschwimmen', $swimRoot, $swim, 1);
        $adults = $child('Erwachsenenschwimmen', $swimRoot, $swim, 2);
        $aqua = $child('Aqua-Fitness', $fitRoot, $fit, 1);
        $yogaCat = $child('Yoga & Pilates', $fitRoot, $yoga, 2);

        $courses = [
            [$kids, 'Kinderschwimmen – Wassergewöhnung', '4–5 Jahre', 4, 5, 'Spielerisch das Wasser entdecken: Gleiten, Tauchen, Springen.'],
            [$kids, 'Kinderschwimmen – Seepferdchen', '5–7 Jahre', 5, 7, 'Sicher schwimmen lernen bis zum Seepferdchen-Abzeichen.'],
            [$kids, 'Kinderschwimmen – Fortgeschrittene', '7–10 Jahre', 7, 10, 'Technik verbessern: Kraul, Rücken und Ausdauer.'],
            [$adults, 'Schwimmen für Erwachsene – Anfänger', 'ab 16 Jahren', 16, null, 'Endlich schwimmen lernen – in kleiner Gruppe ohne Druck.'],
            [$adults, 'Kraultechnik für Erwachsene', 'ab 16 Jahren', 16, null, 'Effizient kraulen mit Videoanalyse und Atemtechnik.'],
            [$aqua, 'Aqua-Fitness', 'Erwachsene', 18, null, 'Gelenkschonendes Ganzkörpertraining im Wasser.'],
            [$yogaCat, 'Yoga Basics', 'Erwachsene', 16, null, 'Grundhaltungen, Atmung und Entspannung für Einsteiger.'],
            [$yogaCat, 'Pilates – Starke Mitte', 'Erwachsene', 16, null, 'Gezieltes Training für Rücken, Bauch und Haltung.'],
        ];

        return collect($courses)->map(fn ($c, $i) => tap(Course::where('title->de', $c[1])->first() ?? new Course(['title' => $c[1]]), fn (Course $course) => $course->fill([
            'category_id' => $c[0]->id,
            'summary' => $c[5],
            'description' => "<p>{$c[5]}</p><p>Max. Gruppengröße laut Termin, Material wird gestellt.</p>",
            'goal' => '<p>Sicherheit, Freude an der Bewegung und sichtbare Fortschritte.</p>',
            'requirements' => '<p>Bequeme Kleidung bzw. Badebekleidung, Handtuch, Trinkflasche.</p>',
            'age_group' => $c[2],
            'age_min' => $c[3],
            'age_max' => $c[4],
            'duration' => '8 Einheiten à 45 Minuten',
            'is_published' => true,
            'sort_order' => $i,
        ])->save()));
    }

    /**
     * @return Collection<int, Trainer>
     */
    private function trainers(): Collection
    {
        $trainerUser = $this->account('trainer@example.test', 'Trainer Test', Role::Trainer);

        return collect([
            ['Anna', 'Huber', 'Staatlich geprüfte Schwimmlehrerin mit 10 Jahren Erfahrung im Kinderschwimmen.', $trainerUser->id],
            ['Lukas', 'Berger', 'Rettungsschwimmer und Techniktrainer für Erwachsene.', null],
            ['Sophie', 'Wagner', 'Aqua-Fitness- und Pilates-Trainerin.', null],
            ['David', 'Moser', 'Yogalehrer (500 h) mit Schwerpunkt Hatha und Vinyasa.', null],
        ])->map(fn ($t) => Trainer::updateOrCreate(
            ['first_name' => $t[0], 'last_name' => $t[1]],
            ['bio' => $t[2], 'user_id' => $t[3], 'email' => strtolower($t[0]).'@kursplatz.example.test'],
        ));
    }

    /**
     * @return array{0: Collection<int, Participant>, 1: Collection<int, Participant>}
     */
    private function customers(): array
    {
        $demo = $this->account('kunde@example.test', 'Kunde Test', Role::Kunde);
        $demo->participants()->firstOrCreate(['first_name' => 'Kunde', 'last_name' => 'Test'], ['is_account_holder' => true]);
        $demoChildren = collect([['Lena', 7], ['Jonas', 5]])->map(fn ($c) => $demo->participants()->firstOrCreate(
            ['first_name' => $c[0], 'last_name' => 'Test'],
            ['birth_date' => now()->subYears($c[1])->subMonths(3)->toDateString(), 'is_account_holder' => false],
        ));

        $pool = collect();
        foreach (range(1, 15) as $i) {
            $first = fake()->firstName();
            $last = fake()->lastName();
            $user = $this->account("kunde$i@example.test", "$first $last", Role::Kunde);
            [$holderFirst, $holderLast] = User::splitName($user->name);
            // Über das Konto statt über (zufällige) Namen finden – erneutes Seeden legt nichts doppelt an.
            $pool->push($user->participants()->firstOrCreate(['is_account_holder' => true], ['first_name' => $holderFirst, 'last_name' => $holderLast]));

            $childFirst = fake()->firstName();
            if ($i % 3 !== 0) {
                $pool->push($user->participants()->where('is_account_holder', false)->orderBy('id')->first()
                    ?? $user->participants()->create([
                        'first_name' => $childFirst,
                        'last_name' => $holderLast,
                        'birth_date' => now()->subYears(4 + $i % 7)->toDateString(),
                        'is_account_holder' => false,
                    ]));
            }
        }

        return [$pool, $demoChildren];
    }

    /**
     * @param  Collection<int, Course>  $courses
     * @param  Collection<int, Location>  $locations
     * @param  Collection<int, Trainer>  $trainers
     * @return Collection<int, CourseDate>
     */
    private function courseDates(Collection $courses, Collection $locations, Collection $trainers): Collection
    {
        $times = [['16:00', '16:45'], ['17:00', '17:45'], ['18:30', '19:30'], ['09:00', '10:00']];

        return collect(self::DATE_PLAN)->map(function (array $plan, int $i) use ($courses, $locations, $trainers, $times) {
            $start = now()->startOfDay()->addDays(3 + $i * 3);
            [$from, $to] = $times[$i % count($times)];

            return CourseDate::updateOrCreate(
                ['course_id' => $courses[$i % $courses->count()]->id, 'starts_on' => $start->toDateString(), 'time_from' => $from],
                [
                    'location_id' => $locations[$i % $locations->count()]->id,
                    'trainer_id' => $trainers[$i % $trainers->count()]->id,
                    'ends_on' => $start->copy()->addWeeks(7)->toDateString(),
                    'cancel_until' => $start->copy()->subDays(2)->toDateString(),
                    'weekday' => $start->isoWeekday(),
                    'time_to' => $to,
                    'price_cents' => [8900, 9900, 12900, 6900][$i % 4],
                    'capacity' => $plan[0],
                    'waitlist_capacity' => $plan[2],
                    'units' => 8,
                    'is_bookable_online' => true,
                ],
            );
        });
    }

    /**
     * @param  Collection<int, CourseDate>  $dates
     * @param  Collection<int, Participant>  $pool
     * @param  Collection<int, Participant>  $demoChildren
     */
    private function bookings(Collection $dates, Collection $pool, Collection $demoChildren): void
    {
        foreach ($dates as $i => $date) {
            [, $confirmed, , $waitlisted] = self::DATE_PLAN[$i];

            // Jeder Termin bekommt einen anderen Ausschnitt des Teilnehmer-Pools (deterministisch, ohne Doppelungen).
            $people = $pool->slice(($i * 3) % $pool->count())->concat($pool)->unique('id')->values();

            foreach ($people->take($confirmed) as $p) {
                $this->book($date, $p, BookingStatus::Confirmed);
            }
            foreach ($people->slice($confirmed, $waitlisted)->values() as $pos => $p) {
                $this->book($date, $p, BookingStatus::Waitlist, $pos + 1);
            }
            // Ein paar Stornos zur Veranschaulichung – zählen nicht als belegt.
            if ($i % 4 === 0) {
                $this->book($date, $people[$confirmed + $waitlisted], BookingStatus::Cancelled);
            }
        }

        // Demo-Kunde: je ein Kind in einem freien Termin.
        $this->book($dates[0], $demoChildren[0], BookingStatus::Confirmed);
        $this->book($dates[1], $demoChildren[1], BookingStatus::Confirmed);

        $this->payments();
    }

    /**
     * Zahlungen zur Veranschaulichung: bezahlt, teilweise, offen; Stornogebühr bei jedem zweiten Storno.
     * Nur für Buchungen ohne Einträge – erneutes Seeden verdoppelt nichts.
     */
    private function payments(): void
    {
        // Wartende schulden nichts: Demo-Zahlungen (ohne Ersteller) aus früheren Seeder-Läufen dort entfernen.
        BookingPayment::query()
            ->where('type', PaymentType::Payment->value)
            ->whereNull('created_by')
            ->whereHas('booking', fn ($q) => $q->where('status', BookingStatus::Waitlist->value))
            ->delete();

        $bookings = Booking::query()->whereNotNull('price_cents')->whereDoesntHave('payments')
            ->where('status', '!=', BookingStatus::Waitlist->value)
            ->orderBy('id')->get();

        foreach ($bookings as $booking) {
            $k = $booking->id; // stabil über mehrere Seeder-Läufe
            $entry = match (true) {
                $booking->status === BookingStatus::Cancelled => $k % 2 === 0 ? [PaymentType::CancellationFee, 1500, null] : null,
                $k % 3 === 0 => [PaymentType::Payment, (int) $booking->price_cents, $k % 2 === 0 ? 'Überweisung' : 'Bar'],
                $k % 3 === 1 => [PaymentType::Payment, intdiv((int) $booking->price_cents, 2), 'Bar'],
                default => null,
            };
            if ($entry === null || $entry[1] === 0) {
                continue;
            }

            $payment = new BookingPayment(['type' => $entry[0], 'amount_cents' => $entry[1], 'method' => $entry[2], 'booked_on' => today()->subDays($k % 10)]);
            $payment->booking_id = $booking->id;
            $payment->save();
        }
    }

    private function book(CourseDate $date, Participant $participant, BookingStatus $status, ?int $position = null): void
    {
        Booking::updateOrCreate(
            ['course_date_id' => $date->id, 'participant_id' => $participant->id],
            [
                'status' => $status,
                'price_cents' => $date->price_cents,
                'waitlist_position' => $position,
                'terms_accepted_at' => now(),
                'cancelled_at' => $status === BookingStatus::Cancelled ? now()->subDay() : null,
            ],
        );
    }

    private function account(string $email, string $name, Role $role): User
    {
        $user = User::firstOrNew(['email' => $email]);
        if (! $user->exists) {
            $user->forceFill([
                'name' => $name,
                'password' => 'password',
                'role' => $role,
                'email_verified_at' => now(),
            ])->save();
        }

        return $user;
    }
}
