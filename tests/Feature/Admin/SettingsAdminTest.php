<?php

use App\Models\User;
use App\Support\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function einstellungen(array $o = []): array
{
    return array_merge(['site_name' => 'Schwimmschule Nord', 'tagline' => 'Ab ins Wasser', 'accent_color' => '#C2410C',
        'contact_email' => 'info@nord.example.test', 'home_title' => 'Komm ins Wasser.', 'home_text' => '<p>Hallo</p><script>x</script>'], $o);
}

it('ist nur für Admins', function (string $state, int $status) {
    $this->actingAs(User::factory()->{$state}()->create())->get('/de/admin/einstellungen')->assertStatus($status);
})->with([['admin', 200], ['mitarbeiter', 403], ['trainer', 403]]);

it('speichert Branding und Kontakt', function () {
    Storage::fake('public');

    $this->actingAs(User::factory()->admin()->create())
        ->put('/de/admin/einstellungen', einstellungen(['logo' => UploadedFile::fake()->image('logo.png', 1200, 400)]))
        ->assertRedirect(route('admin.settings.edit'));

    $s = app(Settings::class);
    expect($s->get('site_name'))->toBe('Schwimmschule Nord')->and($s->get('accent_color'))->toBe('#c2410c')
        ->and($s->get('home_text'))->not->toContain('script')->and($s->get('logo_path'))->toStartWith('branding/');
    $this->get('/de/')->assertSee('Schwimmschule Nord')->assertSee('--bs-primary: #c2410c', false)->assertSee($s->get('logo_path'));
});

it('lehnt ungültige Farben und E-Mails ab', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->put('/de/admin/einstellungen', einstellungen(['accent_color' => '#c2410c;}</style>', 'contact_email' => 'kein-mail']))
        ->assertSessionHasErrors(['accent_color', 'contact_email']);
});
