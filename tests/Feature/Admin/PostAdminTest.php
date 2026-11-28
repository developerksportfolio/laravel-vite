<?php

use App\Enums\PostType;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->actingAs(User::factory()->mitarbeiter()->create());
});

it('legt einen geplanten Beitrag mit Bild an', function () {
    $this->post('/de/admin/beitraege', ['type' => 'news', 'title' => 'Neue Kurse', 'body' => '<p>Text</p>', 'published_on' => '2027-03-01',
        'is_published' => '1', 'publish_at' => '2027-03-01 08:00', 'image' => UploadedFile::fake()->image('n.jpg', 1200, 800)])
        ->assertRedirect(route('admin.posts.index'));

    $post = Post::sole();
    expect($post->type)->toBe(PostType::News)->and($post->publish_at->format('Y-m-d H:i'))->toBe('2027-03-01 08:00')
        ->and($post->image_path)->toStartWith('beitraege/');
    Storage::disk('public')->assertExists($post->image_path);
});

it('filtert nach Typ und sucht im Titel', function () {
    Post::factory()->create(['type' => PostType::News, 'title' => 'Meldung A']);
    Post::factory()->create(['type' => PostType::Event, 'title' => 'Sommerfest']);

    $this->get('/de/admin/beitraege?typ=event')->assertSee('Sommerfest')->assertDontSee('Meldung A');
    $this->get('/de/admin/beitraege?q=meldung')->assertSee('Meldung A')->assertDontSee('Sommerfest');
});

it('ersetzt und entfernt Bilder', function () {
    Storage::disk('public')->put('beitraege/alt.jpg', 'x');
    $post = Post::factory()->create(['image_path' => 'beitraege/alt.jpg']);
    $data = ['type' => $post->type->value, 'title' => $post->title, 'published_on' => '2027-01-01', 'is_published' => '1'];

    $this->put("/de/admin/beitraege/{$post->id}", $data + ['image_remove' => '1']);

    expect($post->fresh()->image_path)->toBeNull();
    Storage::disk('public')->assertMissing('beitraege/alt.jpg');
});

it('validiert Pflichtfelder', function () {
    $this->post('/de/admin/beitraege', ['type' => 'quatsch', 'title' => ''])->assertSessionHasErrors(['type', 'title.de', 'published_on']);
});

it('löscht Beiträge samt Bild', function () {
    Storage::disk('public')->put('beitraege/b.jpg', 'x');
    $post = Post::factory()->create(['image_path' => 'beitraege/b.jpg']);

    $this->delete("/de/admin/beitraege/{$post->id}")->assertRedirect(route('admin.posts.index'));

    expect(Post::count())->toBe(0);
    Storage::disk('public')->assertMissing('beitraege/b.jpg');
});
