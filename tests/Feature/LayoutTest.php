<?php

use App\Support\Settings;

it('zeigt Name und Kontakt aus den Einstellungen', function () {
    $s = app(Settings::class);
    $s->set('site_name', 'Schwimmschule Nord');
    $s->set('contact_phone', '+43 512 999');
    $s->set('contact_email', 'info@nord.example.test');

    $this->get('/de/')->assertOk()
        ->assertSee('<title>Schwimmschule Nord</title>', false)
        ->assertSee('Schwimmschule Nord')
        ->assertSee('href="tel:+43512999"', false)
        ->assertSee('href="mailto:info@nord.example.test"', false);
});

it('spielt eine gültige Akzentfarbe als CSS-Variable ein', function () {
    app(Settings::class)->set('accent_color', '#c2410c');

    $this->get('/de/')->assertSee('--bs-primary: #c2410c', false)->assertSee('--bs-primary-rgb: 194, 65, 12', false);
});

it('ignoriert manipulierte Akzentfarben', function () {
    app(Settings::class)->set('accent_color', 'red;}</style><script>alert(1)</script>');

    $html = $this->get('/de/')->assertOk()->getContent();
    expect($html)->not->toContain('alert(1)')->not->toContain('--bs-primary:');
});

it('gibt beim Standard keinen Farb-Block aus', function () {
    expect($this->get('/de/')->getContent())->not->toContain('--bs-primary:');
});

it('zeigt Platzhalter statt Bild ohne Pfad', function () {
    $this->blade('<x-image :path="null" alt="Yoga" />')
        ->assertSee('image-placeholder', false)->assertSee('aria-label="Yoga"', false)->assertDontSee('<img', false);
    $this->blade('<x-image path="kurse/yoga.jpg" alt="Yoga" />')
        ->assertSee('/storage/kurse/yoga.jpg', false)->assertSee('loading="lazy"', false);
});
