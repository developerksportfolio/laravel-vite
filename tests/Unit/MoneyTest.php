<?php

use App\Support\Money;

it('formatiert Cent als Euro im österreichischen Format', function (?int $cents, ?string $out) {
    expect(Money::format($cents))->toBe($out);
})->with([
    [8900, "€\u{00A0}89,00"],
    [124950, "€\u{00A0}1.249,50"],
    [0, "€\u{00A0}0,00"],
    [null, null],
]);
