<?php

namespace Tests\Feature;

use Tests\TestCase;

class SessionCookieTest extends TestCase
{
    public function test_session_cookie_is_same_site_lax_and_http_only(): void
    {
        $response = $this->get(route('login'));

        $cookie = collect($response->headers->getCookies())
            ->first(fn ($c) => $c->getName() === config('session.cookie'));

        $this->assertNotNull($cookie, 'session cookie not set');
        $this->assertSame('lax', strtolower((string) $cookie->getSameSite()));
        $this->assertTrue($cookie->isHttpOnly());
    }

    public function test_bcrypt_default_rounds_is_12(): void
    {
        $source = file_get_contents(base_path('config/hashing.php'));

        $this->assertStringContainsString("env('BCRYPT_ROUNDS', 12)", $source);
    }
}
