<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_factory_creates_a_user(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();

        $this->assertDatabaseHas('users', ['id' => $a->id, 'email' => $a->email]);
        $this->assertNotSame($a->email, $b->email);
        $this->assertNotEmpty($a->password);
        $this->assertTrue(Hash::check('password', $a->password));
    }

    public function test_question_factory_creates_a_question_with_its_own_author(): void
    {
        $q = Question::factory()->create();

        $this->assertDatabaseHas('questions', ['id' => $q->id]);
        $this->assertDatabaseHas('users', ['id' => $q->user_id]);
        $this->assertNotSame('', trim($q->title));
        $this->assertNotSame('', trim($q->body));
        $this->assertLessThanOrEqual(255, strlen($q->title));
    }

    public function test_question_factory_respects_given_author(): void
    {
        $user = User::factory()->create();

        $q = Question::factory()->for($user)->create();

        $this->assertSame($user->id, $q->user_id);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_answer_factory_creates_an_answer_with_question_and_author(): void
    {
        $answer = Answer::factory()->create();

        $this->assertDatabaseHas('questions', ['id' => $answer->question_id]);
        $this->assertDatabaseHas('users', ['id' => $answer->user_id]);
        $this->assertNotSame('', trim($answer->body));
    }
}
