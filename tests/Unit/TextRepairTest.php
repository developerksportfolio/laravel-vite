<?php

use App\Support\Legacy\TextRepair;

it('repariert doppelt kodierte Umlaute', function (string $in, string $out) {
    expect(TextRepair::fix($in))->toBe($out);
})->with([
    ['AnfÃ¤nger', 'Anfänger'],
    ['Ãœber Uns', 'Über Uns'],
    ['SofotÃ¼berweisung', 'Sofotüberweisung'],
    ['JÃ¤nner,  Februar, MÃ¤rz', 'Jänner,  Februar, März'],
]);

it('lässt korrektes UTF-8 unverändert', function (string $text) {
    expect(TextRepair::fix($text))->toBe($text);
})->with(['Größe', 'Jürgen Öztürk', 'Straße 5', 'Café', 'plain ascii']);

it('macht aus Legacy-Text sauberen Klartext', function (?string $in, ?string $out) {
    expect(TextRepair::plain($in))->toBe($out);
})->with([
    ['<p>A-Anf&auml;nger</p>', 'A-Anfänger'],
    ['  Telefon:   +43  ', 'Telefon: +43'],
    ['<br>', null],
    ['', null],
    [null, null],
]);

it('behält HTML, verwirft aber leeres HTML', function () {
    expect(TextRepair::html('<p><strong>Ãœber uns</strong></p>'))->toBe('<p><strong>Über uns</strong></p>')
        ->and(TextRepair::html('<p> </p><br>'))->toBeNull();
});

it('repariert nur die kaputten Stellen und erhält andere Sonderzeichen', function (string $in, string $out) {
    expect(TextRepair::fix($in))->toBe($out);
})->with([
    ['AnfÃ¤nger ✓ Kurs', 'Anfänger ✓ Kurs'],
    ['Größe AnfÃ¤nger', 'Größe Anfänger'],
    ['Pfeil → Ãœbung 😀', 'Pfeil → Übung 😀'],
]);
