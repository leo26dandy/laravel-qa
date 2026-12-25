<?php

namespace Tests\Feature;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RegisterPasswordTest extends TestCase
{
    use RefreshDatabase;

    private function register(string $password)
    {
        return $this->post(route('register'), [
            'name' => 'New User',
            'email' => 'new@example.test',
            'password' => $password,
            'password_confirmation' => $password,
        ]);
    }

    public function test_register_rejects_password_shorter_than_12(): void
    {
        $this->register('abcdefghijk')->assertSessionHasErrors('password'); // 11 chars

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'new@example.test']);
    }

    public function test_register_accepts_12_char_password(): void
    {
        $this->register('abcdefghijkl')->assertSessionHasNoErrors(); // 12 chars

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'new@example.test']);
    }

    public function test_production_rejects_breached_password(): void
    {
        $password = 'correct horse battery';
        $hash = strtoupper(sha1($password));
        $this->app->detectEnvironment(fn () => 'production');
        $this->withoutMiddleware(PreventRequestForgery::class);
        Http::fake(['api.pwnedpasswords.com/*' => Http::response(substr($hash, 5).':42')]);

        $this->register($password)->assertSessionHasErrors('password');

        $this->assertStringContainsString('data leak', session('errors')->first('password'));
        $this->assertGuest();
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/range/'.substr($hash, 0, 5)));
    }

    public function test_production_accepts_password_when_breach_api_fails(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        $this->withoutMiddleware(PreventRequestForgery::class);
        Http::fake(['api.pwnedpasswords.com/*' => Http::response('', 500)]);

        $this->register('correct horse battery')->assertSessionHasNoErrors();

        $this->assertAuthenticated();
    }
}
