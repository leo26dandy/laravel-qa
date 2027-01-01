<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class EditAnswerTest extends TestCase
{
    use RefreshDatabase;

    private Answer $answer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->answer = Answer::factory()->create(['body' => 'Old text']);
    }

    public function test_author_edits_an_answer(): void
    {
        $this->actingAs($this->answer->user);
        $this->get("/answers/{$this->answer->id}/edit")
            ->assertOk()
            ->assertSee('<form action="'.route('answers.update', $this->answer).'" method="post"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('<label for="answer-body"', false)
            ->assertSee('>Old text</textarea>', false);

        $this->put("/answers/{$this->answer->id}", ['body' => 'New text'])
            ->assertRedirect("/questions/{$this->answer->question_id}")
            ->assertSessionHas('success', 'Your answer has been updated!');

        $this->get("/questions/{$this->answer->question_id}")->assertSee('New text')->assertDontSee('Old text');
    }

    public function test_author_deletes_only_that_answer(): void
    {
        $other = Answer::factory()->for($this->answer->question)->for($this->answer->user)->create();

        $this->actingAs($this->answer->user)->delete("/answers/{$this->answer->id}")
            ->assertRedirect("/questions/{$this->answer->question_id}")
            ->assertSessionHas('success', 'Your answer has been deleted!');

        $this->assertModelMissing($this->answer);
        $this->assertModelExists($other);
        $this->assertModelExists($this->answer->question);
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function test_other_users_get_403_even_with_bad_input(bool $ownsTheQuestion): void
    {
        $user = $ownsTheQuestion ? $this->answer->question->user : User::factory()->create();
        $this->actingAs($user);

        $this->get("/answers/{$this->answer->id}/edit")->assertForbidden();
        $this->put("/answers/{$this->answer->id}", ['body' => 'Changed'])->assertForbidden();
        $this->put("/answers/{$this->answer->id}", ['body' => ''])->assertForbidden();
        $this->delete("/answers/{$this->answer->id}")->assertForbidden();

        $this->assertSame('Old text', $this->answer->fresh()->body);
    }

    public function test_guest_goes_to_login(): void
    {
        $this->get("/answers/{$this->answer->id}/edit")->assertRedirect(route('login'));
        $this->put("/answers/{$this->answer->id}", ['body' => 'Changed'])->assertRedirect(route('login'));
        $this->delete("/answers/{$this->answer->id}")->assertRedirect(route('login'));

        $this->assertSame('Old text', $this->answer->fresh()->body);
    }

    public function test_only_the_author_sees_the_buttons(): void
    {
        $url = "/questions/{$this->answer->question_id}";
        $edit = 'href="'.route('answers.edit', $this->answer).'"';
        $delete = 'action="'.route('answers.destroy', $this->answer).'"';

        $this->get($url)->assertOk()->assertDontSee($edit, false)->assertDontSee($delete, false);
        $this->actingAs($this->answer->question->user)->get($url)
            ->assertOk()->assertDontSee($edit, false)->assertDontSee($delete, false);
        $this->flushSession();
        $this->actingAs($this->answer->user)->get($url)
            ->assertOk()->assertSee($edit, false)->assertSee($delete, false)
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertSee("return confirm('Are you sure?')", false);
    }

    #[TestWith([''])]
    #[TestWith(['   '])]
    #[TestWith([['array']])]
    public function test_bad_body_is_rejected(mixed $body): void
    {
        $edit = "/answers/{$this->answer->id}/edit";

        $this->actingAs($this->answer->user)->from($edit)->put("/answers/{$this->answer->id}", ['body' => $body])
            ->assertRedirect($edit)
            ->assertSessionHasErrors('body');

        $this->get($edit)->assertOk();
        $this->assertSame('Old text', $this->answer->fresh()->body);
    }

    public function test_too_long_body_is_rejected_and_the_new_text_stays_in_the_form(): void
    {
        $body = str_repeat('a', 10001);

        $this->actingAs($this->answer->user)->from("/answers/{$this->answer->id}/edit")->followingRedirects()
            ->put("/answers/{$this->answer->id}", ['body' => $body])
            ->assertOk()
            ->assertSee('id="answer-body-error"', false)
            ->assertSee(">$body</textarea>", false);

        $this->assertSame('Old text', $this->answer->fresh()->body);
    }

    public function test_owner_ids_in_the_input_are_ignored(): void
    {
        $other = Answer::factory()->create();

        $this->actingAs($this->answer->user)->put("/answers/{$this->answer->id}", [
            'body' => 'New text',
            'user_id' => $other->user_id,
            'question_id' => $other->question_id,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('answers', [
            'id' => $this->answer->id,
            'body' => 'New text',
            'user_id' => $this->answer->user_id,
            'question_id' => $this->answer->question_id,
        ]);
    }

    public function test_unknown_answer_is_404(): void
    {
        $this->actingAs($this->answer->user);

        $this->get('/answers/999999/edit')->assertNotFound();
        $this->put('/answers/999999', ['body' => 'New text'])->assertNotFound();
        $this->delete('/answers/999999')->assertNotFound();
    }

    public function test_answer_text_is_escaped_in_the_edit_form(): void
    {
        $this->answer->update(['body' => '</textarea><b>html</b>']);

        $this->actingAs($this->answer->user)->get("/answers/{$this->answer->id}/edit")
            ->assertSee('</textarea><b>html</b>')
            ->assertDontSee('<b>html</b>', false);
    }

    public function test_post_edit_and_delete_share_one_limit(): void
    {
        $this->actingAs($this->answer->user);

        for ($i = 1; $i <= 5; $i++) {
            $this->post("/questions/{$this->answer->question_id}/answers", ['body' => "Answer $i"])->assertRedirect();
            $this->put("/answers/{$this->answer->id}", ['body' => "Edit $i"])->assertRedirect();
        }

        $this->post("/questions/{$this->answer->question_id}/answers", ['body' => 'Too many'])->assertStatus(429);
        $this->put("/answers/{$this->answer->id}", ['body' => 'Too many'])->assertStatus(429);
        $this->delete("/answers/{$this->answer->id}")->assertStatus(429);
        $this->assertSame('Edit 5', $this->answer->fresh()->body);
    }
}
