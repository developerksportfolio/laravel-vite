<?php

use App\Enums\VoucherStatus;
use App\Models\Booking;
use App\Models\CourseDate;
use App\Models\Participant;
use App\Models\User;
use App\Models\Voucher;

beforeEach(function () {
    $this->user = User::factory()->create();
    [$this->p1, $this->p2] = Participant::factory()->count(2)->for($this->user)->create()->all();
    $this->date = CourseDate::factory()->create(['price_cents' => 6000, 'capacity' => 5, 'starts_on' => today()->addWeek()]);
    $this->voucher = Voucher::factory()->active()->create(['code' => 'ABCD-EFGH', 'value_cents' => 10000, 'remaining_cents' => 10000]);
});

function buchenMitGutschein(array $data = [])
{
    return test()->actingAs(test()->user)->post('/de/buchen/'.test()->date->id, array_merge([
        'participant_ids' => [test()->p1->id, test()->p2->id], 'phone' => '0660 1', 'terms' => '1', 'voucher_code' => 'abcd efgh',
    ], $data));
}

it('löst beim Online-Buchen auf bestätigte Plätze ein', function () {
    buchenMitGutschein()->assertRedirect(route('account'))
        ->assertSessionHas('status', fn (string $s) => str_contains($s, "Gutschein: €\u{00A0}100,00 angerechnet."));

    $open = Booking::orderBy('id')->get()->map->openCents()->all();
    expect($open)->toBe([0, 2000])
        ->and($this->voucher->refresh()->remaining_cents)->toBe(0)
        ->and($this->voucher->status)->toBe(VoucherStatus::Redeemed);
});

it('bucht nicht, wenn der Code ungültig ist', function () {
    buchenMitGutschein(['voucher_code' => 'XXXX-XXXX'])
        ->assertSessionHasErrors(['voucher_code' => 'Dieser Gutscheincode ist ungültig oder nicht mehr einlösbar.']);

    expect(Booking::count())->toBe(0);
});

it('rechnet auf der Warteliste nichts an', function () {
    $this->date->update(['capacity' => 0, 'waitlist_capacity' => 5]);

    buchenMitGutschein()->assertSessionHas('status', fn (string $s) => str_contains($s, 'Der Gutschein wurde nicht angerechnet, weil kein Platz bestätigt wurde.'));

    expect($this->voucher->refresh()->remaining_cents)->toBe(10000);
});

it('bucht ohne Gutschein wie bisher', function () {
    buchenMitGutschein(['voucher_code' => ''])->assertSessionHasNoErrors();
    expect(Booking::count())->toBe(2)->and($this->voucher->refresh()->remaining_cents)->toBe(10000);
});

it('lässt das Team im Buchungsdetail einlösen', function () {
    $b = Booking::factory()->for($this->date)->create(['price_cents' => 6000]);
    $this->actingAs(User::factory()->mitarbeiter()->create());

    $this->post(route('admin.bookings.voucher', $b), ['voucher_code' => 'ABCD-EFGH'])
        ->assertRedirect(route('admin.bookings.show', $b))
        ->assertSessionHas('status', "Gutschein ABCD-EFGH: €\u{00A0}60,00 angerechnet.");
    expect($b->refresh()->openCents())->toBe(0)->and($this->voucher->refresh()->remaining_cents)->toBe(4000);

    $this->post(route('admin.bookings.voucher', $b), ['voucher_code' => 'ABCD-EFGH'])->assertSessionHasErrors(['voucher_code' => 'Für diese Buchung ist nichts mehr offen.']);
});

it('drosselt Code-Versuche', function () {
    foreach (range(1, 10) as $_) {
        buchenMitGutschein(['voucher_code' => 'XXXX-XXXX']);
    }
    buchenMitGutschein(['voucher_code' => 'XXXX-XXXX'])->assertStatus(429);
});

it('sagt Bescheid, wenn der Gutschein nicht angerechnet werden konnte', function () {
    $this->date->update(['price_cents' => null]);

    buchenMitGutschein()->assertSessionHas('status', fn (string $s) => str_contains($s, 'Der Gutschein konnte nicht angerechnet werden.'));
    expect($this->voucher->refresh()->remaining_cents)->toBe(10000);
});
