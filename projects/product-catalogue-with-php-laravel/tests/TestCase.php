<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests check HTML and behaviour, not CSS/JS, so nobody has to run
        // "npm run build" before running the tests.
        $this->withoutVite();
    }
}
