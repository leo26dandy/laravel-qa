<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class BestAnswerTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_marks_replaces_and_removes_the_best_answer(): void
    {
        $question = Question::factory()->create();
        [$first, $second] = Answer::factory()->count(2)->for($question)->create();
        $page = "/questions/{$question->id}";

        $this->actingAs($question->user)->put("$page/best-answer", ['answer_id' => $first->id])
            ->assertRedirect($page)->assertSessionHas('success', 'Best answer saved');
        $this->assertBest($first->id, $question);

        $this->put("$page/best-answer", ['answer_id' => $second->id])->assertRedirect($page);
        $this->assertBest($second->id, $question);

        // The second time there is nothing to remove, and that is fine.
        foreach ([1, 2] as $_) {
            $this->delete("$page/best-answer")
                ->assertRedirect($page)->assertSessionHas('success', 'Best answer removed');
            $this->assertBest(null, $question);
        }
    }

    public function test_owner_may_mark_their_own_answer(): void
    {
        $question = Question::factory()->create();
        $answer = Answer::factory()->for($question)->for($question->user)->create();

        $this->actingAs($question->user)->put("/questions/{$question->id}/best-answer", ['answer_id' => $answer->id])
            ->assertSessionHasNoErrors();

        $this->assertBest($answer->id, $question);
    }

    public function test_guest_goes_to_login(): void
    {
        $question = $this->questionWithBestAnswer();
        $other = Answer::factory()->for($question)->create();

        $this->put("/questions/{$question->id}/best-answer", ['answer_id' => $other->id])->assertRedirect('/login');
        $this->delete("/questions/{$question->id}/best-answer")->assertRedirect('/login');

        $this->assertBest($question->best_answer_id, $question);
    }

    public function test_only_the_question_owner_may_mark_or_remove(): void
    {
        $question = $this->questionWithBestAnswer();
        $other = Answer::factory()->for($question)->create();

        // The author of an answer does not own the question.
        $this->actingAs($other->user);
        $this->put("/questions/{$question->id}/best-answer", ['answer_id' => $other->id])->assertForbidden();
        $this->put("/questions/{$question->id}/best-answer")->assertForbidden();
        $this->delete("/questions/{$question->id}/best-answer")->assertForbidden();

        $this->assertBest($question->best_answer_id, $question);
    }

    #[TestWith([null])]
    #[TestWith(['text'])]
    #[TestWith([['array']])]
    #[TestWith([999999])]
    public function test_bad_answer_id_is_rejected(mixed $id): void
    {
        $this->assertRejected($this->questionWithBestAnswer(), $id);
    }

    public function test_answer_of_another_question_is_rejected(): void
    {
        $this->assertRejected($this->questionWithBestAnswer(), Answer::factory()->create()->id);
    }

    public function test_unknown_question_gives_404(): void
    {
        $this->actingAs(User::factory()->create());

        $this->put('/questions/999/best-answer', ['answer_id' => 1])->assertNotFound();
        $this->delete('/questions/999/best-answer')->assertNotFound();
    }

    public function test_editing_keeps_the_mark_and_deleting_clears_it(): void
    {
        $question = $this->questionWithBestAnswer();
        $answer = $question->bestAnswer;

        $this->actingAs($answer->user)->put("/answers/{$answer->id}", ['body' => 'Edited body'])
            ->assertSessionHas('success', 'Your answer has been updated!');
        $this->assertBest($answer->id, $question);

        $this->delete("/answers/{$answer->id}")->assertRedirect("/questions/{$question->id}");
        $this->assertBest(null, $question);
        $this->get("/questions/{$question->id}")->assertOk()->assertDontSee('Best answer');
    }

    public function test_best_answer_is_first_and_not_repeated_on_page_two(): void
    {
        $question = Question::factory()->create();
        foreach (range(1, 11) as $i) {
            $answer = Answer::factory()->for($question)->create(['body' => "Body-$i-end", 'created_at' => now()->subHour()->addSeconds($i)]);
        }
        $question->bestAnswer()->associate($answer)->save();

        $this->get("/questions/{$question->id}")
            ->assertSeeInOrder(['Best answer', 'Body-11-end', 'Body-1-end', 'Body-2-end', 'Body-9-end'])
            ->assertDontSee('Body-10-end');
        $this->get("/questions/{$question->id}?page=2")
            ->assertSee('Body-10-end')
            ->assertDontSee('Body-11-end')
            ->assertDontSee('Best answer');

        $this->actingAs($question->user)->followingRedirects()
            ->post("/questions/{$question->id}/answers", ['body' => 'Body-12-end'])
            ->assertSeeInOrder(['Body-10-end', 'Body-12-end']);
    }

    public function test_label_is_public_and_buttons_are_only_for_the_owner(): void
    {
        $question = $this->questionWithBestAnswer();
        $other = Answer::factory()->for($question)->create();
        $url = "/questions/{$question->id}";

        $this->get($url)->assertSee('Best answer')->assertDontSee("$url/best-answer");

        $this->actingAs($other->user)->get($url)->assertSee('Best answer')->assertDontSee("$url/best-answer");

        $this->flushSession();
        $html = $this->actingAs($question->user)->get($url)->assertOk()->getContent();
        // One form to remove the mark, one to mark the other answer.
        $this->assertSame(2, substr_count($html, "$url/best-answer\""));
        $this->assertSame(1, substr_count($html, 'name="answer_id"'));
        $this->assertStringContainsString('name="answer_id" value="'.$other->id.'"', $html);
        $this->assertSame(1, substr_count($html, 'name="_method" value="PUT"'));
        $this->assertSame(1, substr_count($html, 'name="_method" value="DELETE"'));
    }

    public function test_owner_sees_why_a_mark_failed(): void
    {
        $question = $this->questionWithBestAnswer();

        $this->actingAs($question->user)->from("/questions/{$question->id}")->followingRedirects()
            ->put("/questions/{$question->id}/best-answer", ['answer_id' => 999999])
            ->assertOk()
            ->assertSee('The selected answer is invalid.');
    }

    public function test_writes_share_the_answer_limit(): void
    {
        $question = $this->questionWithBestAnswer();
        $url = "/questions/{$question->id}";
        $this->actingAs($question->user);

        foreach (range(1, 4) as $_) {
            $this->put("$url/best-answer", ['answer_id' => $question->best_answer_id])->assertRedirect($url);
            $this->delete("$url/best-answer")->assertRedirect($url);
        }
        $this->post("$url/answers", ['body' => 'Nine']);
        $this->post("$url/answers", ['body' => 'Ten']);

        $this->put("$url/best-answer", ['answer_id' => $question->best_answer_id])->assertTooManyRequests();
        $this->delete("$url/best-answer")->assertTooManyRequests();
        $this->assertBest(null, $question);
    }

    public function test_query_count_for_the_owner_does_not_grow_with_answers(): void
    {
        $question = $this->questionWithBestAnswer();
        $this->actingAs($question->user);
        $before = $this->countQueries("/questions/{$question->id}");

        Answer::factory()->count(5)->for($question)->create();

        $this->assertSame($before, $this->countQueries("/questions/{$question->id}"));
    }

    private function questionWithBestAnswer(): Question
    {
        $question = Question::factory()->create();
        $question->bestAnswer()->associate(Answer::factory()->for($question)->create())->save();

        return $question;
    }

    private function assertBest(?int $answerId, Question $question): void
    {
        $this->assertDatabaseHas('questions', ['id' => $question->id, 'best_answer_id' => $answerId]);
    }

    private function assertRejected(Question $question, mixed $answerId): void
    {
        $this->actingAs($question->user)->from("/questions/{$question->id}")
            ->put("/questions/{$question->id}/best-answer", ['answer_id' => $answerId])
            ->assertRedirect("/questions/{$question->id}")
            ->assertSessionHasErrors('answer_id');

        $this->assertBest($question->best_answer_id, $question);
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
