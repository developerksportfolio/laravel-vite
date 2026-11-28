<?php

use App\Models\Booking;
use App\Models\Category;
use App\Models\Course;
use App\Models\CourseDate;
use App\Models\Gallery;
use App\Models\Location;
use App\Models\Newsletter;
use App\Models\Post;
use App\Models\Sport;
use App\Models\Trainer;
use App\Models\TrainerBilling;
use App\Models\Voucher;
use App\Models\VoucherTemplate;

// Admin-Seiten (deutsche Pfade) für Tests über alle Seiten – legt die nötigen Daten an.

/** @return list<string> */
function adminSeitenTeil1(): array
{
    $course = Course::factory()->create(['duration' => '8 × 45 min']);
    $date = CourseDate::factory()->for($course)->create(['starts_on' => now()->addWeek()]);

    return [
        '/admin', '/admin/kurse', '/admin/kurse/neu', "/admin/kurse/{$course->id}/bearbeiten",
        "/admin/kurse/{$course->id}/termine/neu", "/admin/kurse/{$course->id}/termine/{$date->id}/bearbeiten",
        '/admin/sportarten', '/admin/sportarten/neu', '/admin/sportarten/'.Sport::factory()->create()->id.'/bearbeiten',
        '/admin/kategorien', '/admin/kategorien/neu', '/admin/kategorien/'.Category::factory()->create()->id.'/bearbeiten',
        '/admin/orte', '/admin/orte/neu', '/admin/orte/'.Location::factory()->create()->id.'/bearbeiten',
        '/admin/trainer', '/admin/trainer/neu', '/admin/trainer/'.Trainer::factory()->create()->id.'/bearbeiten',
        '/admin/seiten', '/admin/seiten/impressum',
        '/admin/beitraege', '/admin/beitraege/neu', '/admin/beitraege/'.Post::factory()->create()->id.'/bearbeiten',
        '/admin/galerien', '/admin/galerien/neu', '/admin/galerien/'.Gallery::factory()->create()->id.'/bearbeiten',
        '/admin/einstellungen',
        '/admin/gutschein-vorlagen', '/admin/gutschein-vorlagen/neu', '/admin/gutschein-vorlagen/'.VoucherTemplate::factory()->create(['title' => 'Voucher X'])->id.'/bearbeiten',
    ];
}

/** @return list<string> */
function adminSeitenTeil2(): array
{
    $booking = Booking::factory()->create(['price_cents' => 8900]);
    $date = $booking->courseDate;
    $person = $booking->participant->user;
    $trainer = Trainer::factory()->create();
    $billing = TrainerBilling::factory()->for($trainer)->create();

    return [
        '/admin/buchungen', "/admin/buchungen/{$booking->id}",
        route('admin.courses.dates.participants.index', [$date->course, $date], false),
        route('admin.courses.dates.participants.import', [$date->course, $date], false),
        route('admin.courses.dates.participants.print', [$date->course, $date], false),
        '/admin/personen', '/admin/personen/neu', "/admin/personen/{$person->id}", "/admin/personen/{$person->id}/bearbeiten",
        '/admin/gutscheine', '/admin/gutscheine/neu', '/admin/gutscheine/'.Voucher::factory()->active()->create()->id,
        '/admin/newsletter/ausgaben', '/admin/newsletter/ausgaben/neu', '/admin/newsletter/ausgaben/'.Newsletter::factory()->create()->id.'/bearbeiten',
        '/admin/newsletter/abonnenten',
        '/admin/abrechnung', "/admin/abrechnung/trainer/{$trainer->id}", "/admin/abrechnung/abrechnungen/{$billing->id}",
    ];
}
