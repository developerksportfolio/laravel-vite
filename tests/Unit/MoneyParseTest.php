<?php

use App\Support\Money;

it('liest Euro-Eingaben als Cent', function (?string $in, ?int $out) {
    expect(Money::parse($in))->toBe($out);
})->with([
    ['89', 8900], ['89,5', 8950], ['89,00', 8900], ['1.249,50', 124950], ['1249.50', 124950],
    ['€ 89,00', 8900], [' 0 ', 0], ['', null], [null, null], ['abc', null], ['-5', null], ['1.2.3', null], ['89,999', null],
    ['99.999,99', 9999999], ['100.000', null], ['99999999', null],
]);
