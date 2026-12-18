<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests check the server side only. Without this, any test that
        // renders the HTML page needs built frontend assets (npm run build)
        // or a running Vite dev server. CI builds the frontend separately.
        $this->withoutVite();
    }
}
