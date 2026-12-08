<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Page tests check Inertia props, not compiled assets, so they must not depend on `npm run build`.
        $this->withoutVite();
    }
}
