<?php

use App\Models\User;
use App\Support\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

function heroSettings(array $extra): TestResponse
{
    return test()->actingAs(User::factory()->admin()->create())
        ->put('/de/admin/einstellungen', ['site_name' => 'Kursplatz', 'accent_color' => '#0e7490'] + $extra);
}

it('zeigt ohne Uploads den bisherigen Hero ohne Medien', function () {
    $this->get('/de')->assertOk()->assertDontSee('hero--media', false)->assertDontSee('<video', false);
});

it('lädt Hintergrundbild und -video hoch und zeigt sie auf der Startseite', function () {
    Storage::fake('public');
    heroSettings([
        'home_hero_image' => UploadedFile::fake()->image('hero.jpg', 2400, 1200),
        'home_hero_video' => UploadedFile::fake()->create('hero.mp4', 500, 'video/mp4'),
    ])->assertSessionHasNoErrors();

    $s = app(Settings::class);
    $image = $s->get('home_hero_image');
    $video = $s->get('home_hero_video');
    Storage::disk('public')->assertExists([$image, $video]);
    expect(getimagesize(Storage::disk('public')->path($image))[0])->toBeLessThanOrEqual(2000);

    $this->get('/de')->assertOk()
        ->assertSee('hero--media', false)
        ->assertSee('autoplay muted loop playsinline', false)
        ->assertSee('poster="'.Storage::disk('public')->url($image).'"', false)
        ->assertSee('<source src="'.Storage::disk('public')->url($video).'" type="video/mp4"', false);
});

it('lehnt falsche Videoformate ab', function () {
    Storage::fake('public');
    heroSettings(['home_hero_video' => UploadedFile::fake()->create('hero.mov', 100, 'video/quicktime')])
        ->assertSessionHasErrors('home_hero_video');
    expect(app(Settings::class)->get('home_hero_video'))->toBeNull();
});

it('entfernt Bild und Video wieder und löscht die Dateien', function () {
    Storage::fake('public');
    heroSettings(['home_hero_image' => UploadedFile::fake()->image('hero.jpg', 800, 400), 'home_hero_video' => UploadedFile::fake()->create('hero.webm', 100, 'video/webm')]);
    $s = app(Settings::class);
    [$image, $video] = [$s->get('home_hero_image'), $s->get('home_hero_video')];

    heroSettings(['home_hero_image_remove' => '1', 'home_hero_video_remove' => '1'])->assertSessionHasNoErrors();

    expect([$s->get('home_hero_image'), $s->get('home_hero_video')])->toBe([null, null]);
    Storage::disk('public')->assertMissing([$image, $video]);
});

it('ersetzt ein Video und löscht das alte', function () {
    Storage::fake('public');
    heroSettings(['home_hero_video' => UploadedFile::fake()->create('a.mp4', 100, 'video/mp4')]);
    $old = app(Settings::class)->get('home_hero_video');
    heroSettings(['home_hero_video' => UploadedFile::fake()->create('b.mp4', 100, 'video/mp4')]);

    Storage::disk('public')->assertMissing($old);
    expect(app(Settings::class)->get('home_hero_video'))->not->toBe($old);
});

it('zeigt nur ein Bild ohne Video, wenn kein Video hochgeladen ist', function () {
    Storage::fake('public');
    heroSettings(['home_hero_image' => UploadedFile::fake()->image('hero.jpg', 800, 400)]);

    $this->get('/de')->assertSee('hero--media', false)->assertSee('--hero-image: url(', false)->assertDontSee('<video', false);
});

it('lädt das Video am Handy und bei reduzierter Bewegung gar nicht erst', function () {
    Storage::fake('public');
    heroSettings(['home_hero_video' => UploadedFile::fake()->create('hero.mp4', 100, 'video/mp4')]);

    $this->get('/de')->assertSee('media="(min-width: 768px) and (prefers-reduced-motion: no-preference)"', false);
});

it('bietet einen Knopf zum Anhalten des Videos', function () {
    Storage::fake('public');
    heroSettings(['home_hero_video' => UploadedFile::fake()->create('hero.mp4', 100, 'video/mp4')]);

    $this->get('/de')->assertSee('data-hero-video-toggle', false)->assertSee('aria-label="Video anhalten"', false);
    $this->get('/en')->assertSee('aria-label="Pause video"', false);
});

it('speichert nichts, wenn das Hintergrundbild unlesbar ist – auch kein neues Logo', function () {
    Storage::fake('public');
    heroSettings(['logo' => UploadedFile::fake()->image('alt.png', 200, 100)]);
    $oldLogo = app(Settings::class)->get('logo_path');

    // Abgeschnittenes JPEG: Kopf gültig (besteht die Bildprüfung), Inhalt nicht lesbar.
    $echt = UploadedFile::fake()->image('voll.jpg', 800, 400);
    $kaputt = UploadedFile::fake()->createWithContent('hero.jpg', substr((string) file_get_contents($echt->getRealPath()), 0, 400));
    heroSettings(['logo' => UploadedFile::fake()->image('neu.png', 200, 100), 'home_hero_image' => $kaputt])
        ->assertSessionHasErrors('home_hero_image');

    expect(app(Settings::class)->get('logo_path'))->toBe($oldLogo);
    Storage::disk('public')->assertExists($oldLogo);
    expect(Storage::disk('public')->files('branding'))->toBe([$oldLogo]);
});

it('akzeptiert MP4-Videos, die als video/x-m4v erkannt werden (z. B. Stock-Videos, iPhone)', function () {
    Storage::fake('public');
    heroSettings(['home_hero_video' => UploadedFile::fake()->create('hero.mp4', 500, 'video/x-m4v')])->assertSessionHasNoErrors();

    $video = app(Settings::class)->get('home_hero_video');
    expect($video)->not->toBeNull();
    $this->get('/de')->assertSee('type="video/mp4"', false);
});
