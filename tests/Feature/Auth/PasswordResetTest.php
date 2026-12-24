<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
            $response = $this->get('/reset-password/'.$notification->token);

            $response->assertStatus(200);

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'password-12345',
                'password_confirmation' => 'password-12345',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login'));

            $this->assertTrue(Hash::check('password-12345', $user->fresh()->password));

            return true;
        });
    }

    public function test_password_change_logs_out_other_sessions(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->get('/questions/create')->assertOk();

        // The reset happens in another browser; this session only sees the new hash.
        User::find($user->id)->forceFill(['password' => Hash::make('password-12345')])->save();
        $this->app['auth']->forgetGuards();

        $this->get('/questions/create')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_reset_rejects_short_password_and_wrong_token(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->resetPassword($user, $token, 'abcdefghijk')->assertSessionHasErrors('password'); // 11 chars
        $this->resetPassword($user, 'wrong-token', 'password-12345')->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_reset_token_works_only_once(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->resetPassword($user, $token, 'password-12345')->assertSessionHasNoErrors();
        $this->resetPassword($user, $token, 'password-67890')->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password-12345', $user->fresh()->password));
    }

    private function resetPassword(User $user, string $token, string $password): TestResponse
    {
        return $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => $password,
            'password_confirmation' => $password,
        ]);
    }
}
