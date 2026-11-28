<?php

use App\Models\Gallery;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->actingAs(User::factory()->mitarbeiter()->create());
});

it('legt eine Galerie an', function () {
    $this->post('/de/admin/galerien', ['title' => 'Sommerfest', 'taken_on' => '2026-07-24', 'is_published' => '1'])->assertRedirect();

    expect(Gallery::sole()->slug)->toBe('sommerfest');
});

it('lädt mehrere Fotos hoch und hängt sie hinten an', function () {
    $g = Gallery::factory()->create();
    $g->items()->create(['type' => 'photo', 'path' => 'galerie/x.jpg', 'sort_order' => 5]);

    $this->post("/de/admin/galerien/{$g->id}/fotos", ['photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')]])->assertRedirect();

    expect($g->items()->pluck('sort_order')->all())->toBe([5, 6, 7]);
});

it('akzeptiert nur https-Videos', function () {
    $g = Gallery::factory()->create();

    $this->post("/de/admin/galerien/{$g->id}/videos", ['url' => 'javascript:alert(1)'])->assertSessionHasErrors('url');
    $this->post("/de/admin/galerien/{$g->id}/videos", ['url' => 'http://example.test/v'])->assertSessionHasErrors('url');
    $this->post("/de/admin/galerien/{$g->id}/videos", ['url' => 'https://example.test/v', 'caption' => 'Rückblick'])->assertSessionHasNoErrors();

    expect($g->items()->sole()->url)->toBe('https://example.test/v');
});

it('bearbeitet und löscht Einträge nur der eigenen Galerie', function () {
    [$a, $b] = Gallery::factory()->count(2)->create();
    Storage::disk('public')->put('galerie/f.jpg', 'x');
    $item = $a->items()->create(['type' => 'photo', 'path' => 'galerie/f.jpg']);

    $this->put("/de/admin/galerien/{$b->id}/eintraege/{$item->id}", ['caption' => 'X', 'sort_order' => 1])->assertNotFound();
    $this->put("/de/admin/galerien/{$a->id}/eintraege/{$item->id}", ['caption' => 'Start', 'sort_order' => 1])->assertRedirect();
    expect($item->fresh()->caption)->toBe('Start');

    $this->delete("/de/admin/galerien/{$a->id}/eintraege/{$item->id}")->assertRedirect();
    Storage::disk('public')->assertMissing('galerie/f.jpg');
});

it('löscht eine Galerie samt Dateien', function () {
    $g = Gallery::factory()->create();
    Storage::disk('public')->put('galerie/g.jpg', 'x');
    $g->items()->create(['type' => 'photo', 'path' => 'galerie/g.jpg']);

    $this->delete("/de/admin/galerien/{$g->id}")->assertRedirect(route('admin.galleries.index'));

    expect(Gallery::count())->toBe(0);
    Storage::disk('public')->assertMissing('galerie/g.jpg');
});
