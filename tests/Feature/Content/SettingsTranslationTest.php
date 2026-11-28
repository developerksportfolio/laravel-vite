<?php

use App\Models\User;
use App\Models\Voucher;
use App\Notifications\VoucherRequested;
use App\Support\Locale;
use App\Support\Settings;

it('zeigt Startseitentitel und Untertitel in der Sprache mit Rückfall', function () {
    $s = app(Settings::class);
    $s->set('home_title', 'Finde deinen Kurs.');
    $s->set('home_title.en', 'Find your course.');
    $s->set('tagline', 'Kurse buchen');
    $s->set('tagline.sq', 'Rezervo kurse');

    $this->get('/en')->assertSee('Find your course.')->assertSee('Kurse buchen');
    $this->get('/sq')->assertSee('Finde deinen Kurs.')->assertSee('Rezervo kurse');
    $this->get('/de')->assertSee('Finde deinen Kurs.')->assertDontSee('Find your course.');
});

it('speichert Einstellungstexte je Sprache über das Formular', function () {
    $this->actingAs(User::factory()->admin()->create(['locale' => 'en']));
    $this->put(pfad('en', '/admin/einstellungen'), [
        'site_name' => 'Kursplatz', 'accent_color' => '#0e7490',
        'home_title' => ['de' => 'Finde deinen Kurs.', 'en' => 'Find your course.', 'sq' => ''],
    ])->assertSessionHasNoErrors();

    $s = app(Settings::class);
    expect($s->translations('home_title'))->toBe(['de' => 'Finde deinen Kurs.', 'en' => 'Find your course.', 'sq' => null]);

    $this->get(pfad('en', '/admin/einstellungen'))->assertSee('name="home_title[de]" value="Finde deinen Kurs."', false)
        ->assertSee('name="home_title[en]" value="Find your course."', false);
});

it('übernimmt einfache Formularwerte als Deutsch', function () {
    $this->actingAs(User::factory()->admin()->create(['locale' => 'en']));
    $this->put(pfad('en', '/admin/einstellungen'), ['site_name' => 'Kursplatz', 'accent_color' => '#0e7490', 'home_title' => 'Nur Deutsch'])->assertSessionHasNoErrors();

    expect(app(Settings::class)->translations('home_title'))->toBe(['de' => 'Nur Deutsch', 'en' => null, 'sq' => null]);
});

it('nutzt den Zahlungshinweis der Empfängersprache in der Gutschein-Mail', function () {
    $s = app(Settings::class);
    $s->set('voucher_payment_info', 'Bitte überweisen');
    $s->set('voucher_payment_info.en', 'Please transfer');
    $buyer = User::factory()->create(['locale' => 'en']);
    $voucher = Voucher::factory()->create(['buyer_id' => $buyer->id]);

    $en = Locale::using('en', fn () => (new VoucherRequested($voucher))->toMail($buyer));
    $sq = Locale::using('sq', fn () => (new VoucherRequested($voucher))->toMail($buyer));
    expect(implode(' ', $en->introLines))->toContain('Please transfer')
        ->and(implode(' ', $sq->introLines))->toContain('Bitte überweisen');
});
