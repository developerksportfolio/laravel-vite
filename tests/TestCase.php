<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests brauchen keine gebauten Vite-Assets (public/build).
        $this->withoutVite();

        // Der Test-Client schickt sonst „Accept-Language: en-us“ – Tests laufen standardmäßig auf Deutsch.
        $this->withHeader('Accept-Language', 'de-DE,de;q=0.9');
    }
}
