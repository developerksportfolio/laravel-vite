<?php

use App\Actions\Newsletter\SendNewsletter;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\CourseDate;
use App\Models\Newsletter;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherTemplate;
use App\Support\Settings;
use Illuminate\Support\Facades\Mail;

it('leitet Team-Konten nach dem Login in den Admin und Kunden ins Konto', function (string $role, string $target) {
    $u = User::factory()->create(['role' => Role::from($role)]);
    $this->post('/de/login', ['email' => $u->email, 'password' => 'password'])->assertRedirect($target);
})->with([
    'Kunde' => ['kunde', '/de/konto'],
    'Mitarbeiter' => ['mitarbeiter', '/de/admin'],
    'Trainer' => ['trainer', '/de/admin'],
    'Admin' => ['admin', '/de/admin'],
]);

it('behält das gemerkte Ziel nach dem Login', function () {
    $u = User::factory()->mitarbeiter()->create();
    $date = CourseDate::factory()->create();

    $this->get("/de/buchen/{$date->id}")->assertRedirect('/de/login');
    $this->post('/de/login', ['email' => $u->email, 'password' => 'password'])->assertRedirect("/de/buchen/{$date->id}");
});

it('nennt das PDF einer Wartelisten-Buchung Wartelistenbestätigung', function () {
    $b = Booking::factory()->waitlist()->create();
    $html = view('pdf.booking', ['booking' => $b->load('courseDate.course', 'participant'), 'site' => app(Settings::class)->all()])->render();

    expect($html)->toContain('Wartelistenbestätigung')->not->toContain('Anmeldebestätigung');
});

it('zeigt Aktionsgutscheine unter Meine Gutscheine', function () {
    Mail::fake();
    $kunde = User::factory()->create(['email' => 'eva@example.at']);
    NewsletterSubscriber::factory()->confirmed()->create(['email' => 'eva@example.at']);
    $t = VoucherTemplate::factory()->create(['values' => [1000]]);
    $n = Newsletter::factory()->create(['voucher_template_id' => $t->id, 'voucher_value_cents' => 1000]);

    app(SendNewsletter::class)->handle($n, User::factory()->admin()->create());

    $v = Voucher::sole();
    expect($v->buyer_id)->toBe($kunde->id);
    $this->actingAs($kunde)->get('/de/konto/gutscheine')->assertSee($v->code);
});

it('spricht ohne APP_LOCALE Deutsch', function () {
    expect(file_get_contents(config_path('app.php')))->toContain("env('APP_LOCALE', 'de')");
});
