<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CleanupTest extends TestCase
{
    use RefreshDatabase;

    // Rolled back together: both migrations own a best_answer_id column.
    private const COUNTER_MIGRATIONS = [
        'database/migrations/2026_12_19_000000_drop_counter_columns_from_questions_table.php',
        'database/migrations/2026_12_25_000001_add_best_answer_id_to_questions_table.php',
    ];

    public function test_index_author_name_has_no_dead_link(): void
    {
        $user = User::create([
            'name' => 'Alice Author',
            'email' => 'alice@example.test',
            'password' => Hash::make('secret'),
        ]);
        $user->questions()->create(['title' => 'Some title', 'body' => 'Some body']);

        $this->get('/questions')
            ->assertOk()
            ->assertSee('Asked Alice Author')
            ->assertDontSee('Alice Author</a>', false);
    }

    public function test_root_redirects_to_question_list(): void
    {
        $this->get('/')->assertRedirect(route('questions.index'));
    }

    public function test_home_route_is_gone(): void
    {
        $this->get('/home')->assertNotFound();

        $user = User::create([
            'name' => 'Home User',
            'email' => 'home@example.test',
            'password' => Hash::make('secret'),
        ]);
        $this->actingAs($user)->get('/home')->assertNotFound();
    }

    public function test_login_redirects_to_question_list(): void
    {
        User::create([
            'name' => 'Login User',
            'email' => 'login@example.test',
            'password' => Hash::make('correct-password-123'),
        ]);

        $this->post(route('login'), [
            'email' => 'login@example.test',
            'password' => 'correct-password-123',
        ])->assertRedirect('/questions');
    }

    public function test_register_redirects_to_question_list(): void
    {
        $this->post(route('register'), [
            'name' => 'New User',
            'email' => 'new@example.test',
            'password' => 'a-long-password-123',
            'password_confirmation' => 'a-long-password-123',
        ])->assertRedirect('/questions');
    }

    public function test_no_broadcasting_auth_route(): void
    {
        $uris = array_map(fn ($r) => $r->uri(), app('router')->getRoutes()->getRoutes());

        $this->assertNotContains('broadcasting/auth', $uris);
    }

    public function test_questions_table_has_no_counter_columns(): void
    {
        foreach (['answers', 'votes', 'views'] as $column) {
            $this->assertFalse(Schema::hasColumn('questions', $column), "$column still exists");
        }
    }

    public function test_index_and_show_have_no_counters_or_status(): void
    {
        $user = User::create([
            'name' => 'Counter Author',
            'email' => 'counter@example.test',
            'password' => Hash::make('secret'),
        ]);
        $question = $user->questions()->create(['title' => 'Counter title', 'body' => 'Counter body']);

        foreach (['/questions', '/questions/'.$question->id] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('Counter title')
                ->assertDontSee('counters', false)
                ->assertDontSee('class="status', false)
                ->assertDontSee('class="vote"', false)
                ->assertDontSee('class="view"', false)
                ->assertDontSee('0 votes', false)
                ->assertDontSee('0 answers', false)
                ->assertDontSee('0 views', false)
                ->assertDontSee('</strong>votes', false)
                ->assertDontSee('</strong>answers', false);
        }
    }

    public function test_counter_migration_rolls_back_and_reapplies(): void
    {
        $this->artisan('migrate:rollback', ['--path' => self::COUNTER_MIGRATIONS])->assertSuccessful();
        foreach (['answers', 'votes', 'views', 'best_answer_id'] as $column) {
            $this->assertTrue(Schema::hasColumn('questions', $column), "$column missing after rollback");
        }

        $this->artisan('migrate')->assertSuccessful();
        foreach (['answers', 'votes', 'views'] as $column) {
            $this->assertFalse(Schema::hasColumn('questions', $column), "$column back after migrate");
        }
    }

    public function test_existing_questions_survive_the_counter_column_drop(): void
    {
        $this->artisan('migrate:rollback', ['--path' => self::COUNTER_MIGRATIONS])->assertSuccessful();

        $user = User::create(['name' => 'Keeper', 'email' => 'keeper@example.test', 'password' => Hash::make('secret')]);
        $question = $user->questions()->create(['title' => 'Kept title', 'body' => 'Kept body']);

        $this->artisan('migrate', ['--path' => self::COUNTER_MIGRATIONS])->assertSuccessful();

        $this->assertDatabaseHas('questions', ['id' => $question->id, 'title' => 'Kept title', 'body' => 'Kept body', 'user_id' => $user->id]);

        $user->delete();
        $this->assertDatabaseMissing('questions', ['id' => $question->id]);
    }
}
