<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class EnvExampleTest extends TestCase
{
    private function env(): string
    {
        return file_get_contents(__DIR__ . '/../../.env.example');
    }

    public function test_env_example_ships_with_debug_off()
    {
        $this->assertMatchesRegularExpression('/^APP_DEBUG=false\r?$/m', $this->env());
    }

    public function test_env_example_uses_database_sessions()
    {
        $this->assertMatchesRegularExpression('/^SESSION_DRIVER=database\r?$/m', $this->env());
    }

    public function test_env_example_uses_current_cache_and_mail_names()
    {
        $this->assertMatchesRegularExpression('/^CACHE_STORE=/m', $this->env());
        $this->assertMatchesRegularExpression('/^MAIL_MAILER=/m', $this->env());
    }

    public function test_env_example_has_no_removed_names()
    {
        foreach (['CACHE_DRIVER', 'MAIL_DRIVER', 'BROADCAST_DRIVER'] as $name) {
            $this->assertDoesNotMatchRegularExpression("/^{$name}=/m", $this->env(), "{$name} is still in .env.example");
        }
    }
}
