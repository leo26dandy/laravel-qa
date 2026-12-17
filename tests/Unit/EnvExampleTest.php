<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class EnvExampleTest extends TestCase
{
    public function test_env_example_ships_with_debug_off()
    {
        $env = file_get_contents(__DIR__ . '/../../.env.example');

        $this->assertMatchesRegularExpression('/^APP_DEBUG=false\r?$/m', $env);
    }
}
