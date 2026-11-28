<?php

use App\Models\Booking;
use App\Models\CourseDate;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

require_once dirname(__DIR__, 2).'/Support/i18n.php';
require_once dirname(__DIR__, 2).'/Support/adminPages.php';

it('zeigt Admin Teil 1 auf Englisch ohne deutsche Reste', function () {
    $this->actingAs(User::factory()->admin()->create(['locale' => 'en']));
    // „Datenschutz“ ist auf /admin/seiten ein Seitenname aus dem Slug (Inhalt), kein Oberflächentext.
    $reste = array_diff(deutscheReste('en'), ['Datenschutz']);

    foreach (adminSeitenTeil1() as $url) {
        $html = $this->get(pfad('en', $url))->assertOk()->assertSee('Bookings')->assertSee('Settings')->getContent();
        $html = sichtbarerText($html);
        foreach ($reste as $text) {
            expect(str_contains($html, e($text)))->toBeFalse("„{$text}“ auf {$url}");
        }
    }
});

it('zeigt Admin Teil 1 auf Albanisch ohne deutsche Reste', function () {
    $this->actingAs(User::factory()->admin()->create(['locale' => 'sq']));
    $reste = array_diff(deutscheReste('sq'), ['Datenschutz']);

    foreach (adminSeitenTeil1() as $url) {
        $html = $this->get(pfad('sq', $url))->assertOk()->assertSee('Rezervimet')->assertSee('Cilësimet')->getContent();
        $html = sichtbarerText($html);
        foreach ($reste as $text) {
            expect(str_contains($html, e($text)))->toBeFalse("„{$text}“ auf {$url}");
        }
    }
});

it('meldet zu kleine Kapazität auf Englisch', function () {
    Notification::fake();
    $this->actingAs(User::factory()->admin()->create(['locale' => 'en']));
    $date = CourseDate::factory()->create(['capacity' => 5, 'starts_on' => now()->addWeek()]);
    Booking::factory()->count(2)->for($date)->create();

    $this->put(pfad('en', "/admin/kurse/{$date->course_id}/termine/{$date->id}"), [
        'starts_on' => now()->addWeek()->toDateString(), 'capacity' => 1, 'extra_capacity' => 0, 'waitlist_capacity' => 0, 'price' => '',
    ])->assertSessionHasErrors(['capacity' => '2 spots are already taken.']);
});
