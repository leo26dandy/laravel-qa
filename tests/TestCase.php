<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        // Laravel logs deprecations to a null channel by default, so tests
        // never see them. Throw instead, so a deprecation fails the test.
        $this->withoutDeprecationHandling();

        // Tests must not need built assets (no npm build in CI test legs).
        $this->withoutVite();
    }
}
