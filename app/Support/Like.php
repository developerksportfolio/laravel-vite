<?php

namespace App\Support;

final class Like
{
    /**
     * Suchbegriff für LIKE: Sonderzeichen escapen und mit % umschließen.
     */
    public static function contains(string $term): string
    {
        return '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
    }
}
