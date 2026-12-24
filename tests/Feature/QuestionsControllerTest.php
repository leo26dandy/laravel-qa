<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class QuestionsControllerTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $email = 'alice@example.test'): User
    {
        return User::create([
            'name' => 'Alice',
            'email' => $email,
            'password' => Hash::make('secret'),
        ]);
    }

    private function makeQuestion(User $user, array $overrides = []): Question
    {
        return $user->questions()->create(array_merge([
            'title' => 'How do I upgrade Laravel',
            'body' => 'Step by step, one major at a time.',
        ], $overrides));
    }

    public function test_guest_can_view_index()
    {
        $response = $this->get('/questions');
        $response->assertStatus(200);
    }

    public function test_index_lists_existing_questions()
    {
        $user = $this->makeUser();
        $this->makeQuestion($user, ['title' => 'Unique title marker']);

        $response = $this->get('/questions');
        $response->assertStatus(200);
        $response->assertSee('Unique title marker');
    }

    public function test_guest_redirected_from_create_form()
    {
        $response = $this->get('/questions/create');
        $response->assertRedirect(route('login'));
    }

    public function test_guest_redirected_from_store()
    {
        $response = $this->post('/questions', ['title' => 't', 'body' => 'b']);
        $response->assertRedirect(route('login'));
    }

    public function test_guest_redirected_from_edit_form()
    {
        $user = $this->makeUser();
        $question = $this->makeQuestion($user);
        $response = $this->get('/questions/'.$question->id.'/edit');
        $response->assertRedirect(route('login'));
    }

    public function test_guest_can_view_show()
    {
        $user = $this->makeUser();
        $question = $this->makeQuestion($user, ['title' => 'Show marker title']);
        $response = $this->get('/questions/'.$question->id);
        $response->assertStatus(200);
        $response->assertSee('Show marker title');
    }

    public function test_authed_user_can_view_create_form()
    {
        $user = $this->makeUser();
        $response = $this->actingAs($user)->get('/questions/create');
        $response->assertStatus(200);
    }

    public function test_authed_user_can_store_question()
    {
        $user = $this->makeUser();
        $response = $this->actingAs($user)->post('/questions', [
            'title' => 'What is best PHP version',
            'body' => 'For Laravel 11 specifically.',
        ]);
        $response->assertRedirect('/questions');
        $this->assertDatabaseHas('questions', [
            'title' => 'What is best PHP version',
            'user_id' => $user->id,
        ]);
    }

    public function test_store_requires_title()
    {
        $user = $this->makeUser();
        $response = $this->actingAs($user)
            ->from('/questions/create')
            ->post('/questions', ['title' => '', 'body' => 'body text']);
        $response->assertRedirect('/questions/create');
        $response->assertSessionHasErrors('title');
    }

    public function test_store_requires_body()
    {
        $user = $this->makeUser();
        $response = $this->actingAs($user)
            ->from('/questions/create')
            ->post('/questions', ['title' => 'title text', 'body' => '']);
        $response->assertRedirect('/questions/create');
        $response->assertSessionHasErrors('body');
    }

    public function test_authed_user_can_view_edit_form()
    {
        $user = $this->makeUser();
        $question = $this->makeQuestion($user);
        $response = $this->actingAs($user)->get('/questions/'.$question->id.'/edit');
        $response->assertStatus(200);
    }

    public function test_authed_user_can_update_question()
    {
        $user = $this->makeUser();
        $question = $this->makeQuestion($user);
        $response = $this->actingAs($user)->put('/questions/'.$question->id, [
            'title' => 'Updated title here',
            'body' => 'Updated body content',
        ]);
        $response->assertRedirect('/questions');
        $this->assertDatabaseHas('questions', [
            'id' => $question->id,
            'title' => 'Updated title here',
        ]);
    }

    public function test_authed_user_can_destroy_question()
    {
        $user = $this->makeUser();
        $question = $this->makeQuestion($user);
        $response = $this->actingAs($user)->delete('/questions/'.$question->id);
        $response->assertRedirect('/questions');
        $this->assertDatabaseMissing('questions', ['id' => $question->id]);
    }

    public function test_duplicate_title_stores_twice()
    {
        $user = $this->makeUser();

        foreach (['First body text', 'Second body text'] as $body) {
            $this->actingAs($user)->post('/questions', [
                'title' => 'Same title twice',
                'body' => $body,
            ])->assertRedirect('/questions')->assertSessionHasNoErrors();
        }

        $this->assertDatabaseCount('questions', 2);
    }

    public function test_two_users_can_use_same_title()
    {
        $alice = $this->makeUser();
        $bob = $this->makeUser('bob@example.test');

        foreach ([$alice, $bob] as $user) {
            $this->flushSession(); // each user has their own session
            $this->actingAs($user)->post('/questions', [
                'title' => 'Shared title',
                'body' => 'Some body text',
            ])->assertRedirect('/questions')->assertSessionHasNoErrors();
        }

        $this->assertDatabaseCount('questions', 2);
    }

    public function test_other_user_cannot_view_edit_form()
    {
        $owner = $this->makeUser();
        $other = $this->makeUser('bob@example.test');
        $question = $this->makeQuestion($owner);

        $this->actingAs($other)->get('/questions/'.$question->id.'/edit')->assertStatus(403);
    }

    public function test_other_user_cannot_update_question()
    {
        $owner = $this->makeUser();
        $other = $this->makeUser('bob@example.test');
        $question = $this->makeQuestion($owner);

        $this->actingAs($other)->put('/questions/'.$question->id, [
            'title' => 'Hijacked title here',
            'body' => 'Hijacked body content',
        ])->assertStatus(403);

        $this->assertDatabaseHas('questions', [
            'id' => $question->id,
            'title' => 'How do I upgrade Laravel',
            'body' => 'Step by step, one major at a time.',
        ]);
    }

    public function test_other_user_cannot_destroy_question()
    {
        $owner = $this->makeUser();
        $other = $this->makeUser('bob@example.test');
        $question = $this->makeQuestion($owner);

        $this->actingAs($other)->delete('/questions/'.$question->id)->assertStatus(403);

        $this->assertDatabaseHas('questions', ['id' => $question->id]);
    }

    public function test_guest_redirected_from_update()
    {
        $owner = $this->makeUser();
        $question = $this->makeQuestion($owner);

        $this->put('/questions/'.$question->id, [
            'title' => 'Guest title here',
            'body' => 'Guest body content',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseHas('questions', [
            'id' => $question->id,
            'title' => 'How do I upgrade Laravel',
        ]);
    }

    public function test_guest_redirected_from_destroy()
    {
        $owner = $this->makeUser();
        $question = $this->makeQuestion($owner);

        $this->delete('/questions/'.$question->id)->assertRedirect(route('login'));

        $this->assertDatabaseHas('questions', ['id' => $question->id]);
    }

    public function test_guest_does_not_see_edit_or_delete_on_index()
    {
        $this->makeQuestion($this->makeUser());

        $this->get('/questions')
            ->assertStatus(200)
            ->assertSee('How do I upgrade Laravel')
            ->assertDontSee('>Edit<', false)
            ->assertDontSee('>Delete<', false);
    }

    public function test_owner_sees_edit_on_index()
    {
        $owner = $this->makeUser();
        $this->makeQuestion($owner);

        $this->actingAs($owner)->get('/questions')
            ->assertStatus(200)
            ->assertSee('>Edit<', false)
            ->assertSee('>Delete<', false);
    }

    public function test_other_user_does_not_see_edit_or_delete_on_index()
    {
        $this->makeQuestion($this->makeUser());
        $other = $this->makeUser('bob@example.test');

        $this->actingAs($other)->get('/questions')
            ->assertStatus(200)
            ->assertSee('How do I upgrade Laravel')
            ->assertDontSee('>Edit<', false)
            ->assertDontSee('>Delete<', false);
    }

    public function test_other_user_gets_403_before_validation_on_update()
    {
        $question = $this->makeQuestion($this->makeUser());
        $other = $this->makeUser('bob@example.test');

        $this->actingAs($other)
            ->put('/questions/'.$question->id, ['title' => '', 'body' => ''])
            ->assertStatus(403);
    }

    public function test_store_rejects_body_over_10000_chars()
    {
        $user = $this->makeUser();

        $this->actingAs($user)->from('/questions/create')->post('/questions', [
            'title' => 'Long body title',
            'body' => str_repeat('a', 10001),
        ])->assertSessionHasErrors('body');

        $this->assertDatabaseCount('questions', 0);
    }

    public function test_store_accepts_body_of_10000_chars()
    {
        $user = $this->makeUser();

        $this->actingAs($user)->post('/questions', [
            'title' => 'Max body title',
            'body' => str_repeat('a', 10000),
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('questions', 1);
    }

    public function test_store_accepts_body_of_10000_four_byte_chars()
    {
        $user = $this->makeUser();
        $body = str_repeat('😀', 10000);

        $this->actingAs($user)->post('/questions', [
            'title' => 'Emoji body title',
            'body' => $body,
        ])->assertSessionHasNoErrors();

        $stored = Question::firstOrFail()->body;
        $this->assertSame(10000, mb_strlen($stored));
        $this->assertSame($body, $stored);
    }

    public function test_store_rejects_non_string_title()
    {
        $user = $this->makeUser();

        $this->actingAs($user)->from('/questions/create')->post('/questions', [
            'title' => ['x'],
            'body' => 'body text',
        ])->assertSessionHasErrors('title');

        $this->assertDatabaseCount('questions', 0);
    }

    public function test_update_rejects_body_over_10000_chars()
    {
        $user = $this->makeUser();
        $question = $this->makeQuestion($user);

        $this->actingAs($user)->from('/questions/'.$question->id.'/edit')
            ->put('/questions/'.$question->id, [
                'title' => 'Updated title here',
                'body' => str_repeat('a', 10001),
            ])->assertSessionHasErrors('body');

        $this->assertDatabaseHas('questions', [
            'id' => $question->id,
            'body' => 'Step by step, one major at a time.',
        ]);
    }

    public function test_store_ignores_user_id_from_request()
    {
        $alice = $this->makeUser();
        $bob = $this->makeUser('bob@example.test');

        $this->actingAs($alice)->post('/questions', [
            'title' => 'Spoof owner title',
            'body' => 'body text',
            'user_id' => $bob->id,
        ]);

        $this->assertDatabaseHas('questions', [
            'title' => 'Spoof owner title',
            'user_id' => $alice->id,
        ]);
    }

    public function test_update_shows_updated_flash()
    {
        $user = $this->makeUser();
        $question = $this->makeQuestion($user);

        $this->actingAs($user)->followingRedirects()
            ->put('/questions/'.$question->id, [
                'title' => 'Updated title here',
                'body' => 'Updated body content',
            ])
            ->assertSee('Your question has been updated')
            ->assertDontSee('successfully submitted');
    }

    public function test_destroy_shows_deleted_flash()
    {
        $user = $this->makeUser();
        $question = $this->makeQuestion($user);

        $this->actingAs($user)->followingRedirects()
            ->delete('/questions/'.$question->id)
            ->assertSee('Your question has been deleted')
            ->assertDontSee('successfully submitted');
    }

    public function test_store_shows_submitted_flash()
    {
        $user = $this->makeUser();

        $this->actingAs($user)->followingRedirects()
            ->post('/questions', [
                'title' => 'Flash store title',
                'body' => 'Flash store body',
            ])
            ->assertSee('Your question has been submitted');
    }

    public function test_slug_migration_rolls_back_and_reapplies()
    {
        $this->artisan('migrate:rollback', [
            '--path' => 'database/migrations/2026_12_17_000000_drop_slug_from_questions_table.php',
        ])->assertSuccessful();
        $this->assertTrue(Schema::hasColumn('questions', 'slug'));

        $this->artisan('migrate')->assertSuccessful();
        $this->assertFalse(Schema::hasColumn('questions', 'slug'));
    }

    public function test_api_user_route_is_gone()
    {
        $this->get('/api/user')->assertStatus(404);
        $this->assertArrayNotHasKey('api', config('auth.guards'));
    }

    public function test_user_text_is_escaped_on_every_page(): void
    {
        $user = $this->makeUser();
        $user->forceFill(['name' => '<b>name-html</b>'])->save();
        $question = $user->questions()->create([
            'title' => '<b>title-html</b>',
            'body' => '</textarea><b>body-html</b>',
        ]);
        $this->actingAs($user);

        $pages = [
            '/questions' => ['title', 'name', 'body'],
            "/questions/{$question->id}" => ['title', 'name', 'body'],
            "/questions/{$question->id}/edit" => ['title', 'body'],
        ];

        foreach ($pages as $url => $fields) {
            $response = $this->get($url)->assertOk();

            foreach ($fields as $field) {
                $response->assertSee("<b>{$field}-html</b>"); // escaped text is there
                $response->assertDontSee("<b>{$field}-html</b>", false); // raw HTML is not
            }
        }
    }
}
