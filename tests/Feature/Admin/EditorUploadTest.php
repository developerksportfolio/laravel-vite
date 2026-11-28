<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('public'));

it('lädt Editor-Bilder hoch und liefert die URL', function () {
    $this->actingAs(User::factory()->mitarbeiter()->create())
        ->postJson('/de/admin/uploads', ['image' => UploadedFile::fake()->image('a.png', 800, 600)])
        ->assertCreated()->assertJsonPath('location', fn ($url) => str_contains($url, '/storage/editor/'));
});

it('lehnt Nicht-Bilder und Unbefugte ab', function () {
    $path = tempnam(sys_get_temp_dir(), 'upl');
    file_put_contents($path, '<?php echo 1;');

    $this->actingAs(User::factory()->mitarbeiter()->create())
        ->postJson('/de/admin/uploads', ['image' => new UploadedFile($path, 'x.jpg', null, null, true)])->assertUnprocessable();
    $this->actingAs(User::factory()->trainer()->create())
        ->postJson('/de/admin/uploads', ['image' => UploadedFile::fake()->image('a.png')])->assertForbidden();
});

it('rendert das Editor-Feld mit Upload-URL', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->withViewErrors([])->blade('<form><x-form.editor name="body" label="Text" value="<p>Hallo</p>" /></form>')
        ->assertSee('data-editor', false)->assertSee(route('admin.uploads.store'), false)->assertSee('&lt;p&gt;Hallo&lt;/p&gt;', false);
});
