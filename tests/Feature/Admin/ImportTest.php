<?php

use App\Actions\Admin\CreateCustomer;
use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\CourseDate;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->actingAs(User::factory()->mitarbeiter()->create());
    $this->date = CourseDate::factory()->create(['capacity' => 10, 'price_cents' => 6000, 'starts_on' => today()->addWeek()]);
});

function importDatei(string $name, string $content): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'imp');
    file_put_contents($path, $content);

    return new UploadedFile($path, $name, null, null, true);
}

function importieren(string $content)
{
    $date = test()->date;

    return test()->post(route('admin.courses.dates.participants.import.store', [$date->course, $date]), ['file' => importDatei('liste.csv', $content)]);
}

it('zeigt das Import-Formular und die Vorlage', function () {
    $this->get(route('admin.courses.dates.participants.import', [$this->date->course, $this->date]))->assertOk()->assertSee('Vorname');
    expect($this->get(route('admin.import.template'))->assertOk()->streamedContent())->toStartWith("\u{FEFF}Vorname;Nachname;E-Mail;Geburtsdatum;Telefon");
});

it('importiert eine Excel-CSV (Windows-1252, Semikolon, deutsches Datum)', function () {
    Notification::fake();
    $content = mb_convert_encoding("Vorname;Nachname;E-Mail;Geburtsdatum;Telefon\r\nJürgen;Müller;JM@Example.at;05.03.2015;0660 123\r\n", 'Windows-1252', 'UTF-8');

    importieren($content)->assertRedirect()
        ->assertSessionHas('status', fn (string $s) => str_contains($s, '1 bestätigt') && str_contains($s, '1 neues Konto'));

    $p = Participant::where('last_name', 'Müller')->sole();
    expect([$p->first_name, $p->birth_date->format('Y-m-d'), $p->user->email, $p->user->phone, $p->user->role])
        ->toBe(['Jürgen', '2015-03-05', 'jm@example.at', '0660 123', Role::Kunde]);
    $b = $p->bookings()->sole();
    expect([$b->status, $b->source, $b->price_cents])->toBe([BookingStatus::Confirmed, BookingSource::Admin, 6000]);
    Notification::assertNothingSent();
});

it('liest UTF-8 mit BOM, Komma und ISO-Datum', function () {
    importieren("\u{FEFF}vorname,nachname,email,geburtsdatum\nÄnne,Öster,anne@example.at,2016-01-31\n")->assertSessionHasNoErrors();

    expect(Participant::where('first_name', 'Änne')->sole()->birth_date->format('Y-m-d'))->toBe('2016-01-31');
});

it('verwendet bestehende Konten und Teilnehmer wieder', function () {
    $u = app(CreateCustomer::class)->handle(['name' => 'Eva Graf', 'email' => 'eva@example.at']);
    $kind = $u->participants()->create(['first_name' => 'Lia', 'last_name' => 'Graf', 'birth_date' => '2018-04-01']);

    importieren("Vorname;Nachname;E-Mail;Geburtsdatum\nlia;GRAF;EVA@example.at;01.04.2018\nTim;Graf;eva@example.at;\n")
        ->assertSessionHas('status', fn (string $s) => str_contains($s, '2 bestätigt') && str_contains($s, '0 neue Konten'));

    expect(User::where('email', 'eva@example.at')->count())->toBe(1)
        ->and($u->participants()->count())->toBe(3)
        ->and($kind->bookings()->count())->toBe(1);
});

it('speichert nichts, wenn eine Zeile fehlerhaft ist, und nennt die Zeile', function () {
    importieren("Vorname,Nachname,E-Mail,Geburtsdatum\nAnna,Huber,anna@example.at,\nBen,,keine-mail,31.02.2015\n")
        ->assertSessionHasErrors('file');

    $errors = session('errors')->get('file');
    expect($errors)->toContain('Zeile 3: Nachname fehlt.')
        ->toContain('Zeile 3: E-Mail ist ungültig.')
        ->toContain('Zeile 3: Geburtsdatum ist ungültig (TT.MM.JJJJ).')
        ->and(User::where('email', 'anna@example.at')->exists())->toBeFalse()
        ->and(Booking::count())->toBe(0);
});

it('meldet fehlende Pflichtspalten', function () {
    importieren("Name;Mail\nAnna;anna@example.at\n")->assertSessionHasErrors(['file' => 'Spalte „Vorname“ fehlt.']);
});

it('bucht über die Kapazität hinaus auf die Warteliste und meldet Doppelte', function () {
    $this->date->update(['capacity' => 1]);

    importieren("Vorname;Nachname;E-Mail\nA;Eins;a@example.at\nB;Zwei;b@example.at\n")
        ->assertSessionHas('status', fn (string $s) => str_contains($s, '1 bestätigt') && str_contains($s, '1 auf der Warteliste'));

    importieren("Vorname;Nachname;E-Mail\nA;Eins;a@example.at\n")
        ->assertSessionHas('status', fn (string $s) => str_contains($s, '1 bereits gebucht'));
});

it('lehnt zu große und falsche Dateien ab', function () {
    $date = $this->date;
    $this->post(route('admin.courses.dates.participants.import.store', [$date->course, $date]), ['file' => UploadedFile::fake()->image('bild.png')])
        ->assertSessionHasErrors('file');
    $zeilen = "Vorname;Nachname;E-Mail\n".str_repeat("A;B;a@example.at\n", 501);
    importieren($zeilen)->assertSessionHasErrors(['file' => 'Höchstens 500 Zeilen pro Import.']);
});

it('erkennt bestehende Kinder auch ohne Geburtsdatum in der Datei', function () {
    $u = app(CreateCustomer::class)->handle(['name' => 'Eva Berger', 'email' => 'eltern@example.at']);
    $mia = $u->participants()->create(['first_name' => 'Mia', 'last_name' => 'Berger', 'birth_date' => '2015-03-05']);
    Booking::factory()->for($this->date)->for($mia)->create();

    importieren("Vorname;Nachname;E-Mail\nMia;Berger;eltern@example.at\n")
        ->assertSessionHas('status', fn (string $s) => str_contains($s, '1 bereits gebucht'));

    expect($u->participants()->where('first_name', 'Mia')->count())->toBe(1)
        ->and(Booking::count())->toBe(1);
});
