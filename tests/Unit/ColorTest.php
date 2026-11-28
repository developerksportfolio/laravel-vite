<?php

use App\Support\Color;

it('erkennt nur sechsstellige Hex-Farben', function (?string $v, bool $ok) {
    expect(Color::isHex($v))->toBe($ok);
})->with([['#0e7490', true], ['#ABCDEF', true], ['#fff', false], ['red', false], ['#0e7490;}</style>', false], [null, false]]);

it('rechnet in RGB um und dunkelt ab', function () {
    expect(Color::rgb('#0e7490'))->toBe('14, 116, 144')
        ->and(Color::shade('#ffffff', 0.5))->toBe('#808080')
        ->and(Color::shade('#0e7490', 0))->toBe('#0e7490');
});
