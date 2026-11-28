<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\CourseDate;
use App\Models\Trainer;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->trainer()->create();
    $this->trainer = Trainer::factory()->create(['user_id' => $this->user->id]);
    $this->actingAs($this->user);
});

it('listet nur eigene Termine, kommende und kürzlich vergangene', function () {
    $mine = CourseDate::factory()->create(['trainer_id' => $this->trainer->id, 'starts_on' => today()->addDays(3)]);
    $mine->course->update(['title' => 'Mein Kurs']);
    $past = CourseDate::factory()->create(['trainer_id' => $this->trainer->id, 'starts_on' => today()->subDays(10)]);
    $past->course->update(['title' => 'Letzter Kurs']);
    $old = CourseDate::factory()->create(['trainer_id' => $this->trainer->id, 'starts_on' => today()->subDays(90)]);
    $old->course->update(['title' => 'Uralter Kurs']);
    $other = CourseDate::factory()->create(['starts_on' => today()->addDays(3)]);
    $other->course->update(['title' => 'Fremder Kurs']);

    $this->get('/de/admin/mein-bereich/termine')->assertOk()
        ->assertSeeInOrder(['Mein Kurs', 'Letzter Kurs'])
        ->assertDontSee('Fremder Kurs')->assertDontSee('Uralter Kurs');
});

it('zeigt Teilnehmer mit Name, Alter und Telefon, aber ohne E-Mail und Zahlungen', function () {
    $date = CourseDate::factory()->create(['trainer_id' => $this->trainer->id, 'price_cents' => 8900]);
    $b = Booking::factory()->for($date)->create();
    $b->participant->update(['first_name' => 'Lia', 'last_name' => 'Graf', 'birth_date' => now()->subYears(7)->toDateString()]);
    $b->participant->user->update(['phone' => '0660 7777', 'email' => 'eltern@example.at']);
    Booking::factory()->for($date)->waitlist()->create();
    $weg = Booking::factory()->for($date)->create(['status' => BookingStatus::Cancelled]);
    $weg->participant->update(['first_name' => 'Storno', 'last_name' => 'Person']);

    $this->get("/de/admin/mein-bereich/termine/{$date->id}")->assertOk()
        ->assertSee('Lia Graf')->assertSee('0660 7777')->assertSee('Warteliste: 1')
        ->assertDontSee('eltern@example.at')->assertDontSee('Storno Person')
        ->assertDontSee('offen')->assertDontSee('89,00');
});

it('verweigert fremde Termine', function () {
    $this->get('/de/admin/mein-bereich/termine/'.CourseDate::factory()->create()->id)->assertNotFound();
});

it('zeigt einen Hinweis, wenn kein Trainer-Datensatz verknüpft ist', function () {
    $this->actingAs(User::factory()->trainer()->create())->get('/de/admin/mein-bereich/termine')
        ->assertOk()->assertSee('Dein Konto ist noch keinem Trainer zugeordnet.');
});

it('sperrt den Trainer-Bereich für andere Rollen', function () {
    $this->actingAs(User::factory()->mitarbeiter()->create())->get('/de/admin/mein-bereich/termine')->assertForbidden();
    $this->actingAs(User::factory()->create())->get('/de/admin/mein-bereich/termine')->assertForbidden();
});

it('zeigt Trainern die Navigation „Mein Bereich“', function () {
    $this->get('/de/admin')->assertSee('Meine Termine');
});
