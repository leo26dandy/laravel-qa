<?php

namespace Tests\Feature;

use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RateLimitTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $email): User
    {
        return User::create([
            'name' => 'User',
            'email' => $email,
            'password' => Hash::make('secret'),
        ]);
    }

    private function store(User $user, int $n)
    {
        return $this->actingAs($user)->post('/questions', [
            'title' => "Title number $n",
            'body' => 'Body text',
        ]);
    }

    public function test_question_store_is_rate_limited(): void
    {
        $user = $this->makeUser('a@example.test');

        for ($i = 1; $i <= 10; $i++) {
            $this->store($user, $i)->assertRedirect();
        }

        $this->store($user, 11)->assertStatus(429);
    }

    public function test_register_is_rate_limited(): void
    {
        for ($i = 1; $i <= 6; $i++) {
            $response = $this->post('/register', [
                'name' => "Name $i",
                'email' => "new$i@example.test",
                'password' => 'password12345',
                'password_confirmation' => 'password12345',
            ]);

            if ($i <= 5) {
                $response->assertRedirect(RouteServiceProvider::HOME);
                $this->assertAuthenticated();
                $this->assertDatabaseHas('users', ['email' => "new$i@example.test"]);
                $this->post('/logout'); // registration logs in; guest middleware would block the next one
            } else {
                $response->assertStatus(429);
            }
        }
    }

    public function test_password_reset_email_is_rate_limited(): void
    {
        Notification::fake();

        for ($i = 1; $i <= 6; $i++) {
            $this->makeUser("reset$i@example.test");
        }

        for ($i = 1; $i <= 5; $i++) {
            $this->post('/password/email', ['email' => "reset$i@example.test"])
                ->assertStatus(302);
        }

        $this->post('/password/email', ['email' => 'reset6@example.test'])
            ->assertStatus(429);
    }

    public function test_reset_email_limit_does_not_share_register_counter(): void
    {
        Notification::fake();
        $this->makeUser('reset@example.test');

        for ($i = 1; $i <= 5; $i++) {
            $this->post('/register', [
                'name' => "Name $i",
                'email' => "new$i@example.test",
                'password' => 'password12345',
                'password_confirmation' => 'password12345',
            ])->assertRedirect(RouteServiceProvider::HOME);
            $this->post('/logout');
        }

        $this->post('/password/email', ['email' => 'reset@example.test'])
            ->assertStatus(302);
    }

    public function test_rate_limit_is_per_user(): void
    {
        $a = $this->makeUser('a@example.test');
        $b = $this->makeUser('b@example.test');

        for ($i = 1; $i <= 10; $i++) {
            $this->store($a, $i)->assertRedirect();
        }
        $this->store($a, 11)->assertStatus(429);

        $this->store($b, 1)->assertRedirect();
    }

    public function test_login_locks_out_after_5_failed_attempts(): void
    {
        $this->makeUser('login@example.test');

        for ($i = 1; $i <= 5; $i++) {
            $this->post('/login', ['email' => 'login@example.test', 'password' => 'wrong-password'])
                ->assertSessionHasErrors('email');
        }

        // A locked-out form post redirects back with an error (429 is for JSON only).
        $this->post('/login', ['email' => 'login@example.test', 'password' => 'secret'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
