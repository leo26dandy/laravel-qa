<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ]);

            if ($i <= 5) {
                $this->assertNotSame(429, $response->getStatusCode(), "request $i was limited");
                $this->post('/logout'); // registration logs in; guest middleware would block the next one
            } else {
                $response->assertStatus(429);
            }
        }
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
}
