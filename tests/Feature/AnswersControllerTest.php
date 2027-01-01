<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AnswersControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_post_and_sees_a_login_link(): void
    {
        $question = Question::factory()->create();

        $this->post("/questions/{$question->id}/answers", ['body' => 'Hello'])->assertRedirect(route('login'));

        $this->assertDatabaseCount('answers', 0);
        $this->get("/questions/{$question->id}")
            ->assertOk()
            ->assertSee('0 answers')
            ->assertSee('No answers yet.')
            ->assertSee('<a href="'.route('login').'" class="text-indigo-600 underline">Log in</a> to post an answer.', false)
            ->assertDontSee('<textarea', false);
    }

    public function test_user_posts_an_answer_that_guests_can_read(): void
    {
        $user = User::factory()->create(['name' => 'Ann Answerer']);
        $question = Question::factory()->create();

        $this->actingAs($user)->followingRedirects()
            ->post("/questions/{$question->id}/answers", ['body' => 'Restart the queue worker'])
            ->assertOk()
            ->assertSee('Your answer has been submitted');

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->get("/questions/{$question->id}")
            ->assertSee('1 answer')
            ->assertDontSee('1 answers')
            ->assertDontSee('No answers yet.')
            ->assertSee('Restart the queue worker')
            ->assertSee('Ann Answerer');
        $this->assertGuest();
    }

    public function test_owner_ids_in_the_input_are_ignored(): void
    {
        $user = User::factory()->create();
        $question = Question::factory()->create();
        $other = Question::factory()->create();

        $this->actingAs($user)->post("/questions/{$question->id}/answers", [
            'body' => 'Mine',
            'user_id' => $other->user_id,
            'question_id' => $other->id,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('answers', ['body' => 'Mine', 'user_id' => $user->id, 'question_id' => $question->id]);
    }

    public function test_question_owner_can_answer_more_than_once(): void
    {
        $question = Question::factory()->create();

        foreach (['First', 'Second'] as $body) {
            $this->actingAs($question->user)->post("/questions/{$question->id}/answers", ['body' => $body])
                ->assertRedirect("/questions/{$question->id}?page=1");
        }

        $this->assertDatabaseCount('answers', 2);
    }

    #[TestWith([1])]
    #[TestWith([10000])]
    public function test_shortest_and_longest_body_are_saved_and_shown(int $length): void
    {
        $question = Question::factory()->create();
        $body = str_repeat('a', $length);

        $this->actingAs($question->user)->post("/questions/{$question->id}/answers", ['body' => $body])
            ->assertSessionHasNoErrors();

        $this->assertSame($body, Answer::sole()->body);
        $this->get("/questions/{$question->id}")->assertSee("<div class=\"break-words\">$body</div>", false);
    }

    #[TestWith([null])]
    #[TestWith([''])]
    #[TestWith(['   '])]
    #[TestWith([['array']])]
    public function test_bad_body_is_rejected(mixed $body): void
    {
        $this->assertRejected($body);
    }

    public function test_too_long_body_is_rejected_and_kept_in_the_form(): void
    {
        $body = str_repeat('a', 10001);
        $question = $this->assertRejected($body);

        $this->from("/questions/{$question->id}")->followingRedirects()
            ->post("/questions/{$question->id}/answers", ['body' => $body])
            ->assertOk()
            ->assertSee('<label for="answer-body"', false)
            ->assertSee('aria-describedby="answer-body-error"', false)
            ->assertSee('id="answer-body-error"', false)
            ->assertSee($body);
    }

    private function assertRejected(mixed $body): Question
    {
        $question = Question::factory()->create();

        $this->actingAs($question->user)->from("/questions/{$question->id}")
            ->post("/questions/{$question->id}/answers", ['body' => $body])
            ->assertRedirect("/questions/{$question->id}")
            ->assertSessionHasErrors('body');
        $this->get("/questions/{$question->id}")->assertOk();

        $this->assertDatabaseCount('answers', 0);

        return $question;
    }

    public function test_unknown_question_is_404(): void
    {
        $this->actingAs(User::factory()->create())->post('/questions/999/answers', ['body' => 'Hello'])->assertNotFound();
    }

    public function test_answer_text_is_escaped(): void
    {
        $question = Question::factory()->create();
        Answer::factory()->for($question)
            ->for(User::factory()->create(['name' => '<b>name-html</b>']))
            ->create(['body' => "<b>body-html</b>\nsecond line"]);

        $this->get("/questions/{$question->id}")
            ->assertSee('<b>body-html</b>')
            ->assertDontSee('<b>body-html</b>', false)
            ->assertDontSee('<b>name-html</b>', false)
            ->assertSee("<br />\nsecond line", false);
    }

    public function test_eleventh_answer_in_a_minute_is_blocked_for_that_user_only(): void
    {
        $question = Question::factory()->create();
        $this->actingAs($question->user);

        for ($i = 1; $i <= 10; $i++) {
            $this->post("/questions/{$question->id}/answers", ['body' => "Answer $i"])->assertRedirect();
        }
        $this->post("/questions/{$question->id}/answers", ['body' => 'Answer 11'])->assertStatus(429);

        $this->assertDatabaseCount('answers', 10);
        $this->post('/questions', ['title' => 'Still allowed', 'body' => 'Body'])->assertRedirect('/questions');

        $this->flushSession();
        $this->actingAs(User::factory()->create())
            ->post("/questions/{$question->id}/answers", ['body' => 'Another user'])
            ->assertRedirect("/questions/{$question->id}?page=2");
    }

    public function test_answers_are_oldest_first_and_a_new_one_opens_the_last_page(): void
    {
        $question = Question::factory()->create();
        // Same second for all, so the id decides; the oldest one is created last.
        foreach (range(1, 9) as $i) {
            Answer::factory()->for($question)->create(['body' => "Body-$i-end", 'created_at' => '2026-01-02 00:00:00']);
        }
        Answer::factory()->for($question)->create(['body' => 'Body-0-end', 'created_at' => '2026-01-01 00:00:00']);

        $this->actingAs($question->user)->post("/questions/{$question->id}/answers", ['body' => 'Body-10-end'])
            ->assertRedirect("/questions/{$question->id}?page=2");

        $this->get("/questions/{$question->id}")
            ->assertSeeInOrder(array_map(fn ($i) => "Body-$i-end", range(0, 9)))
            ->assertDontSee('Body-10-end');
        $this->get("/questions/{$question->id}?page=2")
            ->assertSee('11 answers')
            ->assertSee('Body-10-end')
            ->assertDontSee('Body-9-end');
    }

    public function test_list_shows_the_right_count_per_question(): void
    {
        foreach ([2, 0, 1] as $i => $count) {
            Question::factory()->has(Answer::factory()->count($count))->create(['created_at' => now()->subMinutes($i)]);
        }

        $this->get('/questions')->assertSeeInOrder(['2 answers', '0 answers', '1 answer'])->assertDontSee('1 answers');
    }

    public function test_query_count_does_not_grow_with_rows(): void
    {
        $question = Question::factory()->has(Answer::factory())->create();
        $before = [$this->countQueries('/questions'), $this->countQueries("/questions/{$question->id}")];

        Answer::factory()->count(5)->for($question)->create();
        Question::factory()->count(4)->has(Answer::factory()->count(2))->create();

        $this->assertSame($before, [$this->countQueries('/questions'), $this->countQueries("/questions/{$question->id}")]);
    }

    private function countQueries(string $url): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get($url)->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }
}
