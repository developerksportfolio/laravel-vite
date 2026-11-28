<?php

use App\Models\Gallery;

function lightboxGalerie(array $items): Gallery
{
    $g = Gallery::factory()->create(['title' => 'Sommer']);
    foreach ($items as $i => $item) {
        $g->items()->create($item + ['sort_order' => $i + 1]);
    }

    return $g;
}

it('rendert eine Lightbox mit allen Fotos in Galerie-Reihenfolge, Videos ausgenommen', function () {
    $g = lightboxGalerie([
        ['type' => 'photo', 'path' => 'galerie/a.jpg', 'caption' => 'Eins'],
        ['type' => 'video', 'url' => 'https://www.youtube.com/watch?v=x'],
        ['type' => 'photo', 'path' => 'galerie/b.jpg', 'caption' => 'Zwei <b>'],
    ]);

    $html = $this->get("/de/galerie/{$g->slug}")->assertOk()->getContent();

    expect($html)->toContain('id="galleryLightbox"')
        ->and(substr_count($html, 'class="carousel-item'))->toBe(2)
        ->and($html)->toMatch('~href="[^"]*galerie/a\.jpg"[^>]*data-lightbox-index="0"~')
        ->toMatch('~href="[^"]*galerie/b\.jpg"[^>]*data-lightbox-index="1"~')
        ->toContain('Zwei &lt;b&gt;')->not->toContain('Zwei <b>')
        ->toContain('1 / 2')
        ->not->toMatch('~youtube[^>]*data-lightbox-index~');
});

it('zeigt bei einem Foto keine Pfeile und keinen Zähler', function () {
    $g = lightboxGalerie([['type' => 'photo', 'path' => 'galerie/a.jpg']]);

    $this->get("/de/galerie/{$g->slug}")->assertOk()
        ->assertSee('id="galleryLightbox"', false)
        ->assertDontSee('carousel-control-prev', false)
        ->assertDontSee('1 / 1');
});

it('rendert ohne Fotos keine Lightbox', function () {
    $g = lightboxGalerie([['type' => 'video', 'url' => 'https://www.youtube.com/watch?v=x']]);

    $this->get("/de/galerie/{$g->slug}")->assertOk()->assertDontSee('galleryLightbox', false);
});

it('beschriftet die Bedienelemente in der Sprache der Seite', function () {
    $g = lightboxGalerie([['type' => 'photo', 'path' => 'galerie/a.jpg'], ['type' => 'photo', 'path' => 'galerie/b.jpg']]);

    $this->get("/en/gallery/{$g->slug}")->assertOk()
        ->assertSee('aria-label="Close"', false)->assertSee('Next photo')->assertSee('Previous photo');
});

it('zeigt bei direkt verlinkten Videos das erste Bild als Vorschau, bei YouTube das Symbol', function () {
    $g = lightboxGalerie([
        ['type' => 'video', 'url' => 'https://cdn.example.org/clip.mp4'],
        ['type' => 'video', 'url' => 'https://www.youtube.com/watch?v=x'],
    ]);

    $html = $this->get("/de/galerie/{$g->slug}")->assertOk()->getContent();
    expect($html)->toContain('<video class="gallery-video-preview')
        ->toContain('src="https://cdn.example.org/clip.mp4#t=0.1"')
        ->toContain('preload="metadata"')
        ->and(substr_count($html, '<video class="gallery-video-preview'))->toBe(1);
});

it('spielt direkt verlinkte Videos in der Lightbox ab, YouTube bleibt ein Link', function () {
    $g = lightboxGalerie([
        ['type' => 'photo', 'path' => 'galerie/a.jpg'],
        ['type' => 'video', 'url' => 'https://cdn.example.org/clip.mp4', 'caption' => 'Clip'],
        ['type' => 'video', 'url' => 'https://www.youtube.com/watch?v=x'],
    ]);

    $html = $this->get("/de/galerie/{$g->slug}")->assertOk()->getContent();
    expect($html)->toMatch('~href="https://cdn\.example\.org/clip\.mp4"[^>]*data-lightbox-index="1"~')
        ->not->toMatch('~youtube[^>]*data-lightbox-index~')
        ->and(substr_count($html, 'class="carousel-item'))->toBe(2)
        ->and($html)->toMatch('~<video class="lightbox-video[^"]*"[^>]*controls[^>]*preload="none"[^>]*>\s*<source src="https://cdn\.example\.org/clip\.mp4"~');
});
