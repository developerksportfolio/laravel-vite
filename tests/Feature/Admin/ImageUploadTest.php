<?php

use App\Models\Course;
use App\Models\User;
use App\Support\ImageUpload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

function echteDatei(string $name, string $content): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'upl');
    file_put_contents($path, $content);

    return new UploadedFile($path, $name, null, null, true);
}

it('verkleinert große Bilder und speichert sie unter zufälligem Namen', function () {
    Storage::fake('public');

    $path = ImageUpload::store(UploadedFile::fake()->image('Urlaub Foto.jpg', 3000, 2000), 'kurse');

    expect($path)->toStartWith('kurse/')->toEndWith('.jpg')->not->toContain('Urlaub');
    Storage::disk('public')->assertExists($path);
    [$w] = getimagesizefromstring(Storage::disk('public')->get($path));
    expect($w)->toBe(1600);
});

it('lehnt getarnte Dateien und SVG ab', function (UploadedFile $file) {
    expect(Validator::make(['bild' => $file], ['bild' => ImageUpload::rules()])->fails())->toBeTrue();
})->with([
    // Echte Dateien statt Fakes: der MIME-Typ wird dann wie im Live-Betrieb aus dem Inhalt erkannt.
    'php als jpg' => fn () => echteDatei('shell.jpg', '<?php system($_GET["c"]); ?>'),
    'svg' => fn () => echteDatei('bild.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
    'zu groß' => fn () => UploadedFile::fake()->image('gross.jpg')->size(6000),
    // Dekompressionsbombe: kleine Datei, riesige Pixelmaße – GD würde Gigabytes anfordern.
    'riesige Pixelmaße' => fn () => UploadedFile::fake()->image('bombe.png', 9000, 10),
]);

it('meldet beschädigte Bilder als Validierungsfehler statt Absturz', function () {
    Storage::fake('public');
    $kaputt = echteDatei('kaputt.jpg', "\xFF\xD8\xFF\xE0".str_repeat('Müll', 500));

    expect(fn () => ImageUpload::store($kaputt, 'kurse', field: 'image'))
        ->toThrow(ValidationException::class, 'Das Bild konnte nicht gelesen werden.');
    expect(Storage::disk('public')->allFiles())->toBe([]);
});

it('behält das alte Bild, wenn das neue nicht gelesen werden kann', function () {
    Storage::fake('public');
    $this->actingAs(User::factory()->mitarbeiter()->create());
    Storage::disk('public')->put('kurse/alt.jpg', 'x');
    $course = Course::factory()->create(['image_path' => 'kurse/alt.jpg']);
    $kaputt = echteDatei('kaputt.jpg', "\xFF\xD8\xFF\xE0".str_repeat('Müll', 500));

    $this->put("/de/admin/kurse/{$course->id}", ['title' => $course->title, 'image' => $kaputt])
        ->assertSessionHasErrors('image');

    Storage::disk('public')->assertExists('kurse/alt.jpg');
    expect($course->fresh()->image_path)->toBe('kurse/alt.jpg');
});

it('löscht Bilder und ignoriert leere Pfade', function () {
    Storage::fake('public');
    Storage::disk('public')->put('kurse/a.jpg', 'x');

    ImageUpload::delete('kurse/a.jpg');
    ImageUpload::delete(null);

    Storage::disk('public')->assertMissing('kurse/a.jpg');
});
