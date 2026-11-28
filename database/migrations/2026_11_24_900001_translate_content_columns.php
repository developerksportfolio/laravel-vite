<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Inhalte mehrsprachig: Textfelder werden zu JSON {"de": …, "en": …, "sq": …}. Bestehende Texte landen unter „de“.
 * Dazu kommt „locales“ (in welchen Sprachen ein Eintrag sichtbar ist) für Seiten, Beiträge, Galerien, Gutschein-Vorlagen.
 */
return new class extends Migration
{
    /**
     * Tabelle => [Spalte => [bisheriger Typ, Länge|null, nullable]].
     *
     * @var array<string, array<string, array{0: string, 1: int|null, 2: bool}>>
     */
    private const COLUMNS = [
        'pages' => ['title' => ['string', 255, false], 'body' => ['longText', null, true]],
        'posts' => ['title' => ['string', 255, false], 'body' => ['longText', null, true]],
        'galleries' => ['title' => ['string', 255, false], 'description' => ['text', null, true]],
        'gallery_items' => ['caption' => ['string', 255, true]],
        'courses' => [
            'title' => ['string', 255, false], 'summary' => ['string', 255, true], 'description' => ['text', null, true],
            'goal' => ['text', null, true], 'requirements' => ['text', null, true], 'age_group' => ['string', 255, true],
            'duration' => ['string', 255, true], 'certificate' => ['string', 255, true],
        ],
        'course_dates' => ['info' => ['text', null, true]],
        'categories' => ['name' => ['string', 255, false], 'description' => ['text', null, true]],
        'sports' => ['name' => ['string', 255, false]],
        'voucher_templates' => ['title' => ['string', 255, false], 'description' => ['text', null, true]],
    ];

    private const VISIBILITY = ['pages', 'posts', 'galleries', 'voucher_templates'];

    public function up(): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            // Erst Platz schaffen (JSON ist länger als der Text), dann umwandeln, dann als JSON typisieren.
            Schema::table($table, function (Blueprint $t) use ($columns) {
                foreach ($columns as $column => [, , $nullable]) {
                    $t->longText($column)->nullable($nullable)->change();
                }
            });
            foreach (array_keys($columns) as $column) {
                DB::table($table)->whereNotNull($column)->update([$column => DB::raw("JSON_OBJECT('de', `{$column}`)")]);
            }
            Schema::table($table, function (Blueprint $t) use ($columns) {
                foreach ($columns as $column => [, , $nullable]) {
                    $t->json($column)->nullable($nullable)->change();
                }
            });
        }

        foreach (self::VISIBILITY as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->json('locales')->nullable());
            DB::table($table)->update(['locales' => json_encode(['de', 'en', 'sq'])]);
        }
    }

    public function down(): void
    {
        foreach (self::VISIBILITY as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn('locales'));
        }

        foreach (self::COLUMNS as $table => $columns) {
            Schema::table($table, function (Blueprint $t) use ($columns) {
                foreach ($columns as $column => [, , $nullable]) {
                    $t->longText($column)->nullable($nullable)->change();
                }
            });
            foreach (array_keys($columns) as $column) {
                DB::table($table)->whereNotNull($column)->update([$column => DB::raw("JSON_UNQUOTE(JSON_EXTRACT(`{$column}`, '$.de'))")]);
            }
            Schema::table($table, function (Blueprint $t) use ($columns) {
                foreach ($columns as $column => [$type, $length, $nullable]) {
                    ($length === null ? $t->{$type}($column) : $t->{$type}($column, $length))->nullable($nullable)->change();
                }
            });
        }
    }
};
