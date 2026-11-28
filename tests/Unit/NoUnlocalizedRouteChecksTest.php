<?php

/*
 * Routen heißen intern „de.courses.index“ usw. Abfragen ohne Sprachteil müssen über
 * App\Routing\LocalizedRoutes laufen (has/is/currentName), feste Pfade über route().
 */
it('nutzt keine Routen-Abfragen oder festen Pfade ohne Sprache', function () {
    $verboten = ['Route::has(', 'routeIs(', 'request()->is(', "url('/", 'Route::currentRouteName(', 'Route::is('];
    $funde = [];
    $dateien = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2).'/app'));
    $views = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2).'/resources/views'));
    foreach ([$dateien, $views] as $iterator) {
        foreach ($iterator as $datei) {
            if (! $datei->isFile() || ! str_ends_with($datei->getFilename(), '.php') || str_ends_with($datei->getPathname(), 'Routing/LocalizedRoutes.php')) {
                continue;
            }
            foreach (file($datei->getPathname()) as $nr => $zeile) {
                foreach ($verboten as $muster) {
                    if (str_contains($zeile, $muster)) {
                        $funde[] = basename($datei->getPathname()).':'.($nr + 1).' '.$muster;
                    }
                }
            }
        }
    }

    expect($funde)->toBe([]);
});
