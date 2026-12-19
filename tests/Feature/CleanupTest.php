<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CleanupTest extends TestCase
{
    use RefreshDatabase;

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
            ->assertSee('Alice Author')
            ->assertDontSee('<a href="#">Alice Author</a>', false);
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

        $this->post('/login', [
            'email' => 'login@example.test',
            'password' => 'correct-password-123',
        ])->assertRedirect('/questions');
    }

    public function test_register_redirects_to_question_list(): void
    {
        $this->post('/register', [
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
}
