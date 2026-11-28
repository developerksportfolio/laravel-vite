<?php

use App\Support\VoucherCode;

it('erzeugt Codes ohne Verwechsler im Format XXXX-XXXX', function () {
    foreach (range(1, 200) as $_) {
        expect(VoucherCode::generate())->toMatch('/^[ABCDEFGHJKMNPQRSTUVWXYZ2-9]{4}-[ABCDEFGHJKMNPQRSTUVWXYZ2-9]{4}$/');
    }
});

it('normalisiert Eingaben', function () {
    expect(VoucherCode::normalize(' ab cd-ef gh '))->toBe('ABCD-EFGH')
        ->and(VoucherCode::normalize('abcdefgh'))->toBe('ABCD-EFGH')
        ->and(VoucherCode::normalize('zu-kurz'))->toBe('ZUKURZ');
});
