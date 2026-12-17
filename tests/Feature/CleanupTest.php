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

    public function test_no_broadcasting_auth_route(): void
    {
        $uris = array_map(fn ($r) => $r->uri(), app('router')->getRoutes()->getRoutes());

        $this->assertNotContains('broadcasting/auth', $uris);
    }
}
