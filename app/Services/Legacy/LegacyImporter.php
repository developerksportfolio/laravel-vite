<?php

namespace App\Services\Legacy;

use App\Enums\PostType;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Course;
use App\Models\CourseDate;
use App\Models\Location;
use App\Models\Page;
use App\Models\Post;
use App\Models\Sport;
use App\Models\Trainer;
use App\Models\User;
use App\Support\Legacy\TextRepair;
use App\Support\Settings;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Überträgt die Daten der Altdatenbank (aq_*) in das neue Datenmodell.
 * Liest nur – die Altdatenbank wird nie verändert. Wiederholbar über natürliche Schlüssel.
 */
final class LegacyImporter
{
    private const PAGES = [
        'aq_about' => 'ueber-uns',
        'aq_agb' => 'agb',
        'aq_impressum' => 'impressum',
        'aq_data' => 'datenschutz',
        'aq_downloads' => 'downloads',
        'aq_partners' => 'partner',
        'aq_links' => 'links',
    ];

    private const EMPTY_CHECK = ['aq_galerie', 'aq_galerie_photos', 'aq_trainer', 'aq_reservation', 'aq_reservation_wait', 'aq_gutscheine', 'aq_newsletter_abo'];

    private const PLACEHOLDERS = ['bitte auswählen'];

    private ImportReport $report;

    private ?string $photosPath = null;

    private bool $dryRun = false;

    /** @var list<string> */
    private array $copiedFiles = [];

    public function __construct(private readonly Settings $settings) {}

    /**
     * @param  string|null  $photosPath  alter Bildordner admin/photos; null = Bilder überspringen
     */
    public function run(?string $photosPath, bool $dryRun = false): ImportReport
    {
        $this->report = new ImportReport;
        $this->photosPath = $photosPath !== null && $photosPath !== '' ? rtrim($photosPath, '/') : null;
        if ($this->photosPath === null) {
            $this->report->note('Bilder: übersprungen (kein --photos angegeben)');
        }
        $this->copiedFiles = [];
        $this->dryRun = $dryRun;

        DB::beginTransaction();

        try {
            $this->importSettings();
            $this->importPages();
            $this->importPosts();
            $this->importPlaces();
            $this->importCategories();
            $this->importCourses();
            $this->importCourseDates();
            $this->importUsers();
            $this->noteEmptyTables();
        } catch (Throwable $e) {
            DB::rollBack();
            $this->deleteCopiedFiles();
            $this->settings->flush();

            throw $e;
        }

        if ($dryRun) {
            DB::rollBack();
            $this->report->note('Testlauf (--dry-run): nichts gespeichert.');
        } else {
            DB::commit();
        }

        $this->settings->flush();

        return $this->report;
    }

    private function legacy(): ConnectionInterface
    {
        return DB::connection('legacy');
    }

    /**
     * @return Collection<int, \stdClass>
     */
    private function rows(string $table): Collection
    {
        if (! Schema::connection('legacy')->hasTable($table)) {
            $this->report->note("$table: Tabelle fehlt");

            return collect();
        }

        return $this->legacy()->table($table)->orderBy('id')->get();
    }

    private function importSettings(): void
    {
        $row = $this->rows('aq_settings')->first();
        if (! $row) {
            return;
        }

        $values = [
            'site_name' => TextRepair::plain($row->var_siteName ?? null),
            'home_text' => TextRepair::html($row->var_hometxt ?? null),
            'seo_city' => TextRepair::plain($row->seo_ort ?? null),
            'seo_keywords' => TextRepair::plain($row->seo_kurs ?? null),
            'contact_phone' => $this->withoutPrefix($row->var_tele ?? null, 'Telefon'),
            'contact_email' => $this->withoutPrefix($row->var_email ?? null, 'E-Mail'),
            'contact_website' => $this->withoutPrefix($row->var_web ?? null, 'Website'),
            'contact_address' => $this->withoutPrefix($row->var_adr ?? null, 'Adresse'),
            'logo_path' => $this->copyImage('home', $row->var_logo ?? null),
        ];

        foreach (array_filter($values, fn ($v) => $v !== null) as $key => $value) {
            $this->settings->set($key, $value);
            $this->report->imported('Einstellungen');
        }
    }

    private function importPages(): void
    {
        foreach (self::PAGES as $table => $slug) {
            $row = $this->rows($table)->first();
            if (! $row) {
                continue;
            }

            Page::updateOrCreate(['slug' => $slug], [
                'title' => TextRepair::plain($row->title_de) ?? Str::headline($slug),
                'body' => TextRepair::html($row->text_de),
            ]);
            $this->report->imported('Seiten');
        }
    }

    private function importPosts(): void
    {
        $sources = [
            'aq_news' => [PostType::News, 'news'],
            'aq_events' => [PostType::Event, 'events'],
            'aq_jobs' => [PostType::Job, null],
        ];

        foreach ($sources as $table => [$type, $folder]) {
            foreach ($this->rows($table) as $row) {
                $title = TextRepair::plain($row->title_de);
                $date = $this->date($row->datum ?? null);
                if ($title === null || $date === null) {
                    $this->report->skipped('Beiträge', "$table #{$row->id} ohne Titel oder Datum");

                    continue;
                }

                // Inhalte sind je Sprache gespeichert – der Altbestand ist deutsch, daher über title->de abgleichen.
                $post = Post::where('type', $type)->whereDate('published_on', $date)->where('title->de', $title)->first()
                    ?? new Post(['type' => $type, 'title' => $title, 'published_on' => $date]);
                $post->body = TextRepair::html($row->text_de);
                $post->image_path = $folder ? $this->imageOrKeep($folder, $row->img ?? null, $post->image_path) : null;
                $post->save();
                $this->report->imported('Beiträge');
            }
        }
    }

    private function importPlaces(): void
    {
        foreach ($this->rows('aq_place') as $row) {
            $this->sport($row->sportart ?? null);
            $city = TextRepair::plain($row->place);
            if ($city === null) {
                $this->report->skipped('Orte', "aq_place #{$row->id} ohne Ort");

                continue;
            }

            Location::updateOrCreate(
                ['name' => $city, 'zip_code' => TextRepair::plain($row->zip_code)],
                ['city' => $city],
            );
            $this->report->imported('Orte');
        }
    }

    private function importCategories(): void
    {
        foreach ($this->rows('aq_menu') as $row) {
            $name = TextRepair::plain($row->title_de);
            if ($name === null) {
                continue;
            }

            $category = Category::whereNull('parent_id')->where('name->de', $name)->first() ?? new Category(['name' => $name, 'parent_id' => null]);
            $category->fill([
                'sport_id' => $this->sport($row->sportart ?? null)?->id,
                'description' => TextRepair::html($row->text_de),
                'image_path' => $this->imageOrKeep('galerie', $row->img1 ?? null, $category->image_path),
                'sort_order' => (int) ($row->sortid ?? 0),
            ])->save();
            $this->report->imported('Kategorien');
        }

        foreach ($this->rows('aq_submenu') as $row) {
            $name = TextRepair::plain($row->title_de);
            $parent = Category::whereNull('parent_id')->where('name->de', TextRepair::plain($row->cat))->first();
            if ($name === null || ! $parent) {
                $this->report->skipped('Kategorien', "aq_submenu #{$row->id} ohne passendes Menü");

                continue;
            }

            $category = Category::where('parent_id', $parent->id)->where('name->de', $name)->first() ?? new Category(['name' => $name, 'parent_id' => $parent->id]);
            $category->fill([
                'sport_id' => $parent->sport_id,
                'description' => TextRepair::html($row->text_de),
                'image_path' => $this->imageOrKeep('galerie', $row->img1 ?? null, $category->image_path),
                'sort_order' => (int) ($row->sortid ?? 0),
            ])->save();
            $this->report->imported('Kategorien');
        }
    }

    private function importCourses(): void
    {
        foreach ($this->rows('aq_courses') as $row) {
            $title = TextRepair::plain($row->title_de);
            if ($title === null) {
                $this->report->skipped('Kurse', "aq_courses #{$row->id} ohne Titel");

                continue;
            }

            $course = Course::where('title->de', $title)->first() ?? new Course(['title' => $title]);
            $course->fill([
                'category_id' => $this->courseCategory(TextRepair::plain($row->cat_menu), TextRepair::plain($row->cat))?->id,
                'description' => TextRepair::html($row->content_de),
                'goal' => TextRepair::html($row->courseaim_de),
                'requirements' => TextRepair::html($row->info_de),
                'age_group' => TextRepair::plain($row->ages_de),
                'duration' => TextRepair::plain($row->duration_de),
                'certificate' => TextRepair::plain($row->certificate_de),
                'admin_note' => TextRepair::plain($row->admininfo_de),
            ])->save();
            $this->report->imported('Kurse');
        }
    }

    private function importCourseDates(): void
    {
        $coursesByNr = $this->rows('aq_courses')
            ->mapWithKeys(fn ($r) => [(string) $r->cat_nr => TextRepair::plain($r->title_de)]);

        foreach ($this->rows('aq_courses_termin') as $row) {
            $startsOn = $this->date($row->coursestart_de);
            if ($startsOn === null) {
                $this->report->skipped('Termine', "aq_courses_termin #{$row->id}: ungültiges Startdatum");

                continue;
            }

            $course = Course::where('title->de', $coursesByNr[(string) $row->cat_nr] ?? null)->first();
            if (! $course) {
                $this->report->skipped('Termine', "aq_courses_termin #{$row->id}: kein Kurs zu cat_nr {$row->cat_nr}");

                continue;
            }

            [$from, $to] = $this->timeRange($row->coursetime_de);

            CourseDate::updateOrCreate(
                ['course_id' => $course->id, 'starts_on' => $startsOn, 'time_from' => $from],
                [
                    'location_id' => Location::where('name', TextRepair::plain($row->place))->value('id'),
                    'trainer_id' => $this->trainerId($row->instructor_de),
                    'ends_on' => $this->date($row->courseend_de),
                    'cancel_until' => $this->date($row->coursecancel_de),
                    'weekday' => $this->weekday($row->courseday_de),
                    'time_to' => $to,
                    'price_cents' => $this->cents($row->courseprice_de),
                    'capacity' => max(0, (int) $row->maxnumber_de),
                    'extra_capacity' => max(0, (int) $row->maxextra_de),
                    'waitlist_capacity' => max(0, (int) $row->maxwait_de),
                    'is_bookable_online' => (bool) $row->online_de,
                    'units' => is_numeric($row->course_units ?? null) ? (int) $row->course_units : null,
                    'info' => TextRepair::plain($row->info_de ?? null),
                    'admin_note' => TextRepair::plain($row->admininfo_de ?? null),
                ],
            );
            $this->report->imported('Termine');
        }
    }

    private function importUsers(): void
    {
        foreach ($this->rows('aq_admin') as $row) {
            $this->upsertUser($row->admin_email, TextRepair::plain($row->admin_name), $row->admin_pass, Role::Admin);
        }

        foreach ($this->rows('aq_user') as $row) {
            $name = TextRepair::plain(trim(($row->user_fname ?? '').' '.($row->user_lname ?? ''))) ?? TextRepair::plain($row->user_name);
            $user = $this->upsertUser($row->user_email, $name, $row->user_pass, Role::Kunde);
            if ($user) {
                $this->importParticipants($user, $row);
            }
        }
    }

    private function upsertUser(?string $email, ?string $name, ?string $md5, Role $role): ?User
    {
        $email = Str::lower(trim((string) $email));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->report->skipped('Nutzer', 'ungültige E-Mail-Adresse');

            return null;
        }

        $user = User::where('email', $email)->first();
        if ($user) {
            // Rolle nie herabstufen – Admin bleibt Admin, auch wenn er zusätzlich Kunde war.
            if ($role === Role::Kunde) {
                $this->report->note("Nutzer: $email existiert bereits – Rolle unverändert ({$user->role->label()})");

                return $user;
            }
        } else {
            $user = new User;
            $user->email = $email;
            $user->password = Hash::make(Str::random(40));
            // Altpasswort nur bei neuen Konten übernehmen – sonst würde ein erneuter Import
            // ein bereits umgestelltes oder geändertes Passwort wieder aufleben lassen.
            $user->legacy_password = preg_match('/^[a-f0-9]{32}$/i', (string) $md5) ? Str::lower((string) $md5) : null;
        }

        $user->name = $name ?? $email;
        $user->role = $role;
        $user->email_verified_at ??= now();
        $user->save();
        $this->report->imported('Nutzer');

        return $user;
    }

    private function importParticipants(User $user, object $legacyUser): void
    {
        $data = $this->rows('aq_user_data')->first(function ($d) use ($legacyUser, $user) {
            $nr = trim((string) ($legacyUser->user_nr ?? ''));

            return $nr !== '' ? trim((string) $d->user_nr) === $nr : Str::lower(trim((string) $d->email)) === $user->email;
        });

        $first = TextRepair::plain($data->firstname ?? $legacyUser->user_fname ?? null);
        $last = TextRepair::plain($data->lastname ?? $legacyUser->user_lname ?? null);
        if ($first !== null) {
            $user->participants()->updateOrCreate(
                ['first_name' => $first, 'last_name' => (string) $last],
                ['is_account_holder' => true],
            );
            $this->report->imported('Teilnehmer');
        }

        $child = TextRepair::plain($data->child_name ?? null);
        if ($child !== null) {
            $parts = explode(' ', $child, 2);
            $user->participants()->updateOrCreate(
                ['first_name' => $parts[0], 'last_name' => $parts[1] ?? (string) $last],
                ['birth_date' => $this->date($data->child_day ?? null), 'is_account_holder' => false],
            );
            $this->report->imported('Teilnehmer');
        }
    }

    private function noteEmptyTables(): void
    {
        foreach (self::EMPTY_CHECK as $table) {
            if (Schema::connection('legacy')->hasTable($table) && $this->legacy()->table($table)->count() === 0) {
                $this->report->note("$table: keine Daten");
            }
        }
    }

    // ----------------------------------------------------------------- Helfer

    private function sport(?string $name): ?Sport
    {
        $name = TextRepair::plain($name);

        return $name === null ? null : (Sport::where('name->de', $name)->first() ?? Sport::create(['name' => $name]));
    }

    private function courseCategory(?string $menu, ?string $cat): ?Category
    {
        $root = Category::whereNull('parent_id')->where('name->de', $menu)->first();
        if (! $root) {
            return null;
        }

        return $root->children->first(fn (Category $c) => $cat !== null && str_contains($cat, (string) $c->german('name'))) ?? $root;
    }

    private function trainerId(?string $name): ?int
    {
        $name = TextRepair::plain($name);
        if ($name === null || in_array(Str::lower($name), self::PLACEHOLDERS, true)) {
            return null;
        }

        return Trainer::query()
            ->whereRaw("CONCAT(first_name, ' ', last_name) = ?", [$name])
            ->value('id');
    }

    /**
     * Ohne --photos bleibt ein bereits importiertes Bild erhalten (erneuter Import ohne Bildordner).
     */
    private function imageOrKeep(string $folder, ?string $file, ?string $current): ?string
    {
        return $this->photosPath === null ? $current : $this->copyImage($folder, $file);
    }

    private function copyImage(string $folder, ?string $file): ?string
    {
        $file = trim((string) $file);
        if ($file === '') {
            return null;
        }

        // Nur reine Dateinamen – verhindert, dass Dateien außerhalb von admin/photos kopiert werden.
        if ($file !== basename($file) || str_contains($file, '..') || str_contains($file, '\\')) {
            $this->report->note("Bild übersprungen, ungültiger Dateiname: $folder/$file");

            return null;
        }

        if ($this->photosPath === null) {
            return null;
        }

        $source = "{$this->photosPath}/$folder/$file";
        if (! is_file($source)) {
            $this->report->note("Bild fehlt: $folder/$file");

            return null;
        }

        $target = "legacy/$folder/$file";
        if ($this->dryRun) {
            return $target;
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($target)) {
            $this->copiedFiles[] = $target;   // nur neu angelegte Dateien bei Fehler wieder entfernen
        }
        $disk->put($target, (string) file_get_contents($source));

        return $target;
    }

    private function deleteCopiedFiles(): void
    {
        Storage::disk('public')->delete($this->copiedFiles);
        $this->copiedFiles = [];
    }

    private function withoutPrefix(?string $value, string $prefix): ?string
    {
        $text = TextRepair::plain($value);

        return $text === null ? null : (TextRepair::plain(preg_replace('/^'.preg_quote($prefix, '/').'\s*:\s*/iu', '', $text)));
    }

    private function date(mixed $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '' || str_starts_with($value, '0000')) {
            return null;
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (Throwable) {
            return null;
        }
    }

    private function weekday(?string $day): ?int
    {
        $day = TextRepair::plain($day);
        $index = $day === null ? false : array_search(Str::lower($day), array_map(Str::lower(...), CourseDate::WEEKDAYS), true);

        return $index === false ? null : (int) $index;
    }

    /**
     * @return array{0: string|null, 1: string|null}
     */
    private function timeRange(?string $value): array
    {
        preg_match_all('/(\d{1,2})[:.](\d{2})/', (string) $value, $m, PREG_SET_ORDER);
        $times = array_map(fn ($t) => sprintf('%02d:%s', $t[1], $t[2]), $m);

        return [$times[0] ?? null, $times[1] ?? null];
    }

    private function cents(?string $price): ?int
    {
        if (! preg_match('/(\d+)(?:[.,](\d{1,2}))?/', (string) $price, $m)) {
            return null;
        }

        return (int) $m[1] * 100 + (int) str_pad($m[2] ?? '0', 2, '0');
    }
}
