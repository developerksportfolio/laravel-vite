<?php

use App\Models\Page;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('lädt ein Bild für eine feste Seite hoch und zeigt es links neben dem Text', function () {
    Storage::fake('public');
    $this->actingAs(User::factory()->admin()->create())
        ->put('/de/admin/seiten/ueber-uns', ['title' => ['de' => 'Über uns'], 'body' => ['de' => '<p>Wir sind ein Team.</p>'], 'is_published' => 1,
            'image' => UploadedFile::fake()->image('team.jpg', 1600, 900)])
        ->assertSessionHasNoErrors();

    $page = Page::findBySlug('ueber-uns');
    expect($page->image_path)->toStartWith('seiten/');
    Storage::disk('public')->assertExists($page->image_path);

    $html = $this->get('/de/ueber-uns')->assertOk()->getContent();
    $html = substr($html, (int) strpos($html, '<main'));
    expect($html)->toContain($page->image_path)
        ->and(strpos($html, $page->image_path))->toBeLessThan(strpos($html, 'Wir sind ein Team.'));
});

it('entfernt das Seitenbild wieder', function () {
    Storage::fake('public');
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->put('/de/admin/seiten/ueber-uns', ['title' => ['de' => 'Über uns'], 'is_published' => 1, 'image' => UploadedFile::fake()->image('a.jpg', 800, 400)]);
    $path = Page::findBySlug('ueber-uns')->image_path;

    $this->put('/de/admin/seiten/ueber-uns', ['title' => ['de' => 'Über uns'], 'is_published' => 1, 'image_remove' => '1'])->assertSessionHasNoErrors();

    expect(Page::findBySlug('ueber-uns')->image_path)->toBeNull();
    Storage::disk('public')->assertMissing($path);
});

it('zeigt Seiten ohne Bild wie bisher als Textspalte', function () {
    Page::factory()->create(['slug' => 'impressum', 'title' => ['de' => 'Impressum'], 'is_published' => true]);
    $this->get('/de/impressum')->assertOk()->assertSee('max-width: 48rem', false)->assertDontSee('col-lg-6', false);
});
