<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Password;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// A crafted request can send name[]=x. The form must come back with errors, not a 500.
class ArrayInputTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, string, list<string>}>
     */
    public static function guestForms(): array
    {
        return [
            'register' => ['/register', '/register', ['name', 'email']],
            'login' => ['/login', '/login', ['email']],
            'forgot password' => ['/forgot-password', '/forgot-password', ['email']],
            'reset password' => ['/reset-password/some-token', '/reset-password', ['email']],
        ];
    }

    /**
     * @param  list<string>  $fields
     */
    #[DataProvider('guestForms')]
    public function test_guest_form_comes_back_with_empty_fields(string $form, string $action, array $fields): void
    {
        $response = $this->from($form)->followingRedirects()
            ->post($action, array_fill_keys($fields, ['array-value']))
            ->assertOk()
            ->assertDontSee('array-value');

        foreach ($fields as $field) {
            $response->assertSee('name="'.$field.'"', false)->assertSee("The {$field} field must be a");
        }
    }

    public function test_reset_link_with_an_array_email_shows_the_form(): void
    {
        $this->get('/reset-password/some-token?email[]=array-value')
            ->assertOk()
            ->assertSee('name="email"', false)
            ->assertDontSee('array-value');
    }

    public function test_reset_with_an_array_token_is_rejected(): void
    {
        $user = User::factory()->create();
        Password::createToken($user);

        $this->from('/reset-password/some-token')->post('/reset-password', [
            'token' => ['array-value'],
            'email' => $user->email,
            'password' => 'a-new-long-password',
            'password_confirmation' => 'a-new-long-password',
        ])->assertRedirect('/reset-password/some-token')->assertSessionHasErrors('token');
    }

    public function test_new_question_form_comes_back_with_empty_fields(): void
    {
        $this->actingAs(User::factory()->create())
            ->from('/questions/create')->followingRedirects()
            ->post('/questions', ['title' => ['array-value'], 'body' => ['array-value']])
            ->assertOk()
            ->assertSee('The title field must be a string.')
            ->assertSee('The body field must be a string.')
            ->assertDontSee('array-value');
    }

    public function test_edit_question_form_comes_back_with_the_saved_text(): void
    {
        $question = Question::factory()->create(['title' => 'Saved title', 'body' => 'Saved body']);

        $this->actingAs($question->user)
            ->from("/questions/{$question->id}/edit")->followingRedirects()
            ->put("/questions/{$question->id}", ['title' => ['array-value'], 'body' => ['array-value']])
            ->assertOk()
            ->assertSee('The title field must be a string.')
            ->assertSee('value="Saved title"', false)
            ->assertSee('Saved body')
            ->assertDontSee('array-value');
    }

    public function test_a_field_the_user_emptied_stays_empty_on_the_edit_form(): void
    {
        $question = Question::factory()->create(['title' => 'Saved title', 'body' => 'Saved body']);

        $this->actingAs($question->user)
            ->from("/questions/{$question->id}/edit")->followingRedirects()
            ->put("/questions/{$question->id}", ['title' => '', 'body' => 'Typed body'])
            ->assertOk()
            ->assertSee('value=""', false)
            ->assertSee('Typed body')
            ->assertDontSee('Saved title');
    }
}
