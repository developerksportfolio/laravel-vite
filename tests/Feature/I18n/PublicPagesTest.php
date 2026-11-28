<?php

use App\Models\Course;
use App\Models\CourseDate;

function i18nKurs(string $title, int $capacity): Course
{
    $course = Course::factory()->create(['title' => $title]);
    CourseDate::factory()->for($course)->create(['starts_on' => now()->addWeek(), 'capacity' => $capacity]);

    return $course;
}

it('zeigt die öffentlichen Seiten auf Englisch', function () {
    $einzel = i18nKurs('Kurs Eins', 1);
    i18nKurs('Kurs Drei', 3);

    $this->get(pfad('en', '/'))->assertOk()
        ->assertSee('Book in 1 minute.')->assertSee('Popular courses')->assertSee('1 spot left')
        ->assertDontSee('Beliebte Kurse')->assertDontSee('Platz frei');
    $this->get(pfad('en', '/kurse'))->assertOk()->assertSee('3 spots left')->assertDontSee('2 courses');
    $this->get(pfad('en', '/kurse?q=Kurs'))->assertSee('Reset filters')->assertSee('Filter')->assertSee('All')->assertDontSee('Sportart')->assertDontSee('Plätze frei');
    $this->get(route('courses.show', $einzel))->assertOk()->assertSee('Dates')->assertSee('Book now')->assertDontSee('Jetzt buchen');
    $this->get(pfad('en', '/news'))->assertOk()->assertSee('No news yet.');
    $this->get(pfad('en', '/login'))->assertOk()->assertSee('Log in')->assertSee('Stay logged in')->assertDontSee('Anmelden');
    $this->get(pfad('en', '/register'))->assertOk()->assertSee('Repeat password')->assertDontSee('Registrieren');
    $this->withUnencryptedCookie('locale', 'en')->get('/en/gibt-es-nicht')->assertNotFound()->assertSee('Page not found')->assertDontSee('Seite nicht gefunden');
});

it('zeigt die öffentlichen Seiten auf Albanisch', function () {
    $einzel = i18nKurs('Kurs Eins', 1);
    i18nKurs('Kurs Drei', 3);

    $this->get(pfad('sq', '/'))->assertOk()->assertSee('Kurset më të kërkuara')->assertSee('1 vend i lirë')->assertDontSee('Beliebte Kurse');
    $this->get(pfad('sq', '/kurse?q=Kurs'))->assertOk()->assertSee('3 vende të lira')->assertSee('Rivendos filtrat')->assertSee('Sporti')->assertDontSee('Sportart');
    $this->get(route('courses.show', $einzel))->assertOk()->assertSee('Rezervo tani')->assertDontSee('Jetzt buchen');
    $this->get(pfad('sq', '/login'))->assertOk()->assertSee('Hyr')->assertDontSee('Angemeldet bleiben');
    $this->withUnencryptedCookie('locale', 'sq')->get('/sq/gibt-es-nicht')->assertNotFound()->assertSee('Faqja nuk u gjet');
});

it('bildet auf Deutsch Ein- und Mehrzahl', function () {
    i18nKurs('Kurs Eins', 1);
    i18nKurs('Kurs Drei', 3);

    $this->get('/de/kurse')->assertSee('1 Platz frei')->assertSee('3 Plätze frei')->assertDontSee('2 Kurse');
});
