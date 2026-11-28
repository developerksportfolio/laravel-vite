<?php

use App\Casts\CleanHtml;
use App\Models\Page;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

function htmlModel(): Model
{
    return new class extends Model
    {
        protected $casts = ['body' => CleanHtml::class];
    };
}

it('entfernt gefährliches HTML beim Setzen', function () {
    $m = htmlModel();
    $m->body = '<p onclick="x()">Hallo <strong>Welt</strong></p><script>alert(1)</script><a href="javascript:evil()">x</a>';

    expect($m->getAttributes()['body'])
        ->toContain('<strong>Welt</strong>')
        ->not->toContain('script')
        ->not->toContain('onclick')
        ->not->toContain('javascript:');
});

it('speichert leeres HTML als null', function () {
    $m = htmlModel();
    $m->body = '<p></p>';

    expect($m->getAttributes()['body'])->toBeNull();
});

it('bereinigt HTML auch beim Lesen von Rohdaten', function () {
    DB::table('pages')->insert(['slug' => 'roh', 'title' => json_encode(['de' => 'Roh']), 'body' => json_encode(['de' => '<p>Ok</p><script>x()</script>']), 'created_at' => now(), 'updated_at' => now()]);

    expect(Page::findBySlug('roh')->body)->toBe('<p>Ok</p>');
});

it('wandelt geschützte Leerzeichen aus dem Editor in normale um, damit Text umbricht', function () {
    $m = htmlModel();
    $m->body = '<h2>Ein&nbsp;Titel</h2><ul><li>erster&nbsp;Punkt</li></ul><p>Ein&nbsp;langer&nbsp;Satz</p>';

    expect($m->getAttributes()['body'])->toBe('<h2>Ein Titel</h2><ul><li>erster Punkt</li></ul><p>Ein langer Satz</p>');
});
