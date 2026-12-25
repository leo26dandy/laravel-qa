<?php

namespace Tests\Feature;

use Tests\TestCase;

class DatabaseGuardTest extends TestCase
{
    public function test_guard_refuses_a_real_database_set_through_db_url(): void
    {
        // Port 1 never answers, so a broken guard cannot reach a real server.
        $_SERVER['DB_URL'] = 'mysql://nobody:nothing@127.0.0.1:1/not_for_tests';

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Refusing to run tests against database not_for_tests');

        try {
            $this->createApplication();
        } finally {
            unset($_SERVER['DB_URL']);
        }
    }
}
