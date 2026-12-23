<?php

namespace Tests\Feature;

use App\Models\Attempt;
use App\Models\Question;
use App\Models\Test;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AttemptTest extends TestCase
{
    use RefreshDatabase;

    public function test_starting_an_attempt_returns_questions_without_answers(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $test = Test::factory()->withQuestions(4)->create();

        $res = $this->postJson("/api/tests/{$test->slug}/attempts")->assertCreated();

        $this->assertCount(4, $res->json('questions'));
        $this->assertArrayNotHasKey('answer', $res->json('questions.0'));
        $this->assertCount(4, $res->json('questions.0.choices'));
    }

    public function test_starting_again_resumes_unfinished_attempt(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $test = Test::factory()->withQuestions(2)->create();

        $first = $this->postJson("/api/tests/{$test->slug}/attempts")->json('attempt.id');
        $second = $this->postJson("/api/tests/{$test->slug}/attempts")->assertOk()->json('attempt.id');

        $this->assertSame($first, $second);
    }

    public function test_submit_grades_answers_and_review_shows_solutions(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $test = Test::factory()->withQuestions(4)->create();
        $attemptId = $this->postJson("/api/tests/{$test->slug}/attempts")->json('attempt.id');
        $questions = $test->questions;

        // đúng 3 câu, bỏ trống 1 câu
        $answers = [
            $questions[0]->id => $questions[0]->answer,
            $questions[1]->id => $questions[1]->answer,
            $questions[2]->id => $questions[2]->answer,
            $questions[3]->id => null,
        ];

        $this->postJson("/api/attempts/$attemptId/submit", ['answers' => $answers])
            ->assertOk()
            ->assertJsonPath('data.correct_count', 3)
            ->assertJsonPath('data.reading_correct', 3)
            ->assertJsonPath('data.listening_score', null)
            ->assertJsonPath('data.total_score', null);

        $review = $this->getJson("/api/attempts/$attemptId")->assertOk();
        $this->assertSame($questions[0]->answer, $review->json('questions.0.answer'));
        $this->assertNull($review->json('questions.3.selected'));

        // không nộp lại được
        $this->postJson("/api/attempts/$attemptId/submit", ['answers' => []])->assertStatus(409);
    }

    public function test_full_test_gets_total_score(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $test = Test::factory()->withQuestions(2)->create();
        $listening = Question::factory()->listening()->create();
        $test->questions()->attach($listening->id, ['position' => 3]);

        $attemptId = $this->postJson("/api/tests/{$test->slug}/attempts")->json('attempt.id');
        $answers = $test->questions()->get()->mapWithKeys(fn ($q) => [$q->id => $q->answer])->all();

        $res = $this->postJson("/api/attempts/$attemptId/submit", ['answers' => $answers])->assertOk();
        $this->assertSame(495, $res->json('data.listening_score'));
        $this->assertSame(495, $res->json('data.reading_score'));
        $this->assertSame(990, $res->json('data.total_score'));
    }

    public function test_user_cannot_access_someone_elses_attempt(): void
    {
        $test = Test::factory()->withQuestions(1)->create();
        $owner = User::factory()->create();
        $attempt = Attempt::create([
            'user_id' => $owner->id, 'test_id' => $test->id, 'started_at' => now(),
            'deadline_at' => now()->addMinutes(15), 'total_questions' => 1,
        ]);

        Sanctum::actingAs(User::factory()->create());
        $this->postJson("/api/attempts/{$attempt->id}/submit", ['answers' => []])->assertNotFound();
        $this->getJson("/api/attempts/{$attempt->id}")->assertNotFound();
    }

    public function test_invalid_answer_value_is_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $test = Test::factory()->withQuestions(1)->create();
        $attemptId = $this->postJson("/api/tests/{$test->slug}/attempts")->json('attempt.id');

        $this->postJson("/api/attempts/$attemptId/submit", ['answers' => [1 => 'E']])
            ->assertUnprocessable();
    }
}
