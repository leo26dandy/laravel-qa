<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ConfigRefreshTest extends TestCase
{
    use RefreshDatabase;

    public function test_session_payload_is_serialized_as_json(): void
    {
        $this->assertSame('json', config('session.serialization'));
    }

    public function test_cache_blocks_unserialize_of_arbitrary_classes(): void
    {
        $this->assertFalse(config('cache.serializable_classes'));
    }

    public function test_sessions_table_has_expected_columns(): void
    {
        $this->assertTrue(Schema::hasTable('sessions'));

        foreach (['id', 'user_id', 'ip_address', 'user_agent', 'payload', 'last_activity'] as $column) {
            $this->assertTrue(Schema::hasColumn('sessions', $column), "sessions.{$column} missing");
        }
    }

    // phpunit.xml forces SESSION_DRIVER=array. Setting config before the first request
    // makes the session manager build the database driver on demand.
    public function test_database_session_is_stored_and_tied_to_user_on_login(): void
    {
        config(['session.driver' => 'database']);

        $this->get(route('login'))->assertOk();
        $this->assertSame(1, DB::table('sessions')->count());
        $this->assertNull(DB::table('sessions')->first()->user_id);

        $user = User::factory()->create(['password' => Hash::make('correct-horse-battery')]);

        $this->withoutMiddleware(PreventRequestForgery::class)
            ->post(route('login'), ['email' => $user->email, 'password' => 'correct-horse-battery'])
            ->assertRedirect();

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('sessions', ['user_id' => $user->id]);
    }

    // Flashed errors must round trip through the sessions table with json serialization.
    public function test_validation_errors_survive_database_session_with_json(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withoutMiddleware(PreventRequestForgery::class)
            ->from('/questions/create')
            ->followingRedirects()
            ->post('/questions', ['title' => '', 'body' => 'some body'])
            ->assertSee('The title field is required.');

        $this->assertGreaterThan(0, DB::table('sessions')->count());
    }

    public function test_password_reset_email_is_sent(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->withoutMiddleware(PreventRequestForgery::class)
            ->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHasNoErrors();

        Notification::assertSentTo($user, ResetPassword::class);
    }
}
