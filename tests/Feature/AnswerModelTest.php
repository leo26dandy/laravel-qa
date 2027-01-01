<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AnswerModelTest extends TestCase
{
    use RefreshDatabase;

    private function questionWithBestAnswer(): Question
    {
        $question = Question::factory()->create();
        $answer = Answer::factory()->for($question)->create();
        $question->bestAnswer()->associate($answer)->save();

        return $question;
    }

    public function test_deleting_the_best_answer_clears_the_mark(): void
    {
        $question = $this->questionWithBestAnswer();

        $question->bestAnswer->delete();

        $this->assertDatabaseHas('questions', ['id' => $question->id, 'best_answer_id' => null]);
    }

    public function test_deleting_a_question_deletes_only_its_answers(): void
    {
        $question = $this->questionWithBestAnswer();
        Answer::factory()->for($question)->create();
        $other = Answer::factory()->create();
        $this->assertCount(2, $question->answers);

        $question->delete();

        $this->assertSame([$other->id], Answer::pluck('id')->all());
    }

    public function test_deleting_a_user_deletes_their_answers_and_clears_the_mark(): void
    {
        $question = $this->questionWithBestAnswer();

        $question->bestAnswer->user->delete();

        $this->assertDatabaseCount('answers', 0);
        $this->assertDatabaseHas('questions', ['id' => $question->id, 'best_answer_id' => null]);
    }

    public function test_owner_and_best_answer_cannot_be_mass_assigned(): void
    {
        $this->assertSame(['body' => 'x'], (new Answer)->fill(['body' => 'x', 'user_id' => 1, 'question_id' => 1])->getAttributes());
        $this->assertSame(['title' => 'x'], (new Question)->fill(['title' => 'x', 'best_answer_id' => 1])->getAttributes());
    }

    public function test_answer_migrations_roll_back_and_keep_questions(): void
    {
        $paths = [
            'database/migrations/2026_12_25_000000_create_answers_table.php',
            'database/migrations/2026_12_25_000001_add_best_answer_id_to_questions_table.php',
        ];
        $user = User::factory()->create();
        $question = Question::factory()->for($user)->create(['title' => 'Kept title']);
        $question->bestAnswer()->associate(Answer::factory()->for($question)->for($user)->create())->save();

        $this->artisan('migrate:rollback', ['--path' => $paths])->assertSuccessful();
        $this->assertFalse(Schema::hasTable('answers'));
        $this->assertFalse(Schema::hasColumn('questions', 'best_answer_id'));
        $this->assertDatabaseHas('questions', ['id' => $question->id, 'title' => 'Kept title', 'user_id' => $user->id]);

        $this->artisan('migrate', ['--path' => $paths])->assertSuccessful();
        $this->assertDatabaseHas('questions', ['id' => $question->id, 'title' => 'Kept title', 'best_answer_id' => null]);
    }
}
