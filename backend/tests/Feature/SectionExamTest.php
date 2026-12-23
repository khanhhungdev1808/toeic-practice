<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\QuestionGroup;
use App\Models\Test;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Thi riêng phần Nghe / Đọc và Mini test rút từ một đề */
class SectionExamTest extends TestCase
{
    use RefreshDatabase;

    private function makeTest(): Test
    {
        $test = Test::factory()->create(['duration_minutes' => 120]);
        $position = 0;
        $add = function (int $part, int $count) use ($test, &$position) {
            $factory = $part <= 4 ? Question::factory()->listening() : Question::factory();
            foreach ($factory->count($count)->create(['part' => $part, 'answer' => 'A']) as $q) {
                $test->questions()->attach($q->id, ['position' => ++$position]);
            }
        };
        $add(1, 6);
        $add(2, 10);
        $add(5, 12);

        return $test;
    }

    public function test_reading_section_has_only_reading_questions_and_75_minutes(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $test = $this->makeTest();

        $res = $this->postJson("/api/tests/{$test->slug}/attempts", ['section' => 'rc'])->assertCreated();
        $res->assertJsonPath('attempt.section', 'rc')->assertJsonPath('attempt.total_questions', 12)->assertJsonCount(12, 'questions');
        $this->assertSame(75, (int) round(now()->parse($res->json('attempt.started_at'))->diffInMinutes($res->json('attempt.deadline_at'))));

        $id = $res->json('attempt.id');
        $answers = collect($res->json('questions'))->mapWithKeys(fn ($q) => [$q['id'] => 'A']);
        $this->postJson("/api/attempts/{$id}/submit", ['answers' => $answers])
            ->assertOk()
            ->assertJsonPath('data.reading_score', 495)
            ->assertJsonPath('data.listening_score', null)
            ->assertJsonPath('data.total_score', null);
        $this->getJson("/api/attempts/{$id}")->assertOk()->assertJsonCount(12, 'questions');
    }

    public function test_mini_test_takes_a_fixed_small_set_and_does_not_count_as_best_score(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $test = $this->makeTest();

        // Đề này chỉ có Part 1, 2, 5 nên mini lấy 2 + 4 + 5 câu
        $first = $this->postJson("/api/tests/{$test->slug}/attempts", ['section' => 'mini'])->assertCreated()->assertJsonCount(11, 'questions');
        // Gọi lại khi chưa nộp: làm tiếp đúng lượt và đúng bộ câu đó
        $again = $this->postJson("/api/tests/{$test->slug}/attempts", ['section' => 'mini'])->assertOk();
        $this->assertSame($first->json('attempt.id'), $again->json('attempt.id'));
        $this->assertSame(array_column($first->json('questions'), 'id'), array_column($again->json('questions'), 'id'));

        $answers = collect($first->json('questions'))->mapWithKeys(fn ($q) => [$q['id'] => 'A']);
        $this->postJson("/api/attempts/{$first->json('attempt.id')}/submit", ['answers' => $answers])->assertOk();

        $this->getJson('/api/tests')->assertJsonPath('data.0.attempts_count', 0)->assertJsonMissingPath('data.0.best_score');
        $this->getJson('/api/me/stats')->assertJsonPath('best_score', null)->assertJsonPath('predicted', null);
    }

    public function test_mini_test_combines_reading_passages_to_the_exact_count(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $test = Test::factory()->create();
        $position = 0;
        // 3 đoạn Part 7 dài 3, 2, 2 câu: cần 4 câu thì phải bỏ đoạn đầu và lấy hai đoạn sau
        foreach ([3, 2, 2] as $size) {
            $group = QuestionGroup::create(['code' => "g{$position}", 'part' => 7, 'passage' => 'x']);
            foreach (Question::factory()->count($size)->create(['part' => 7, 'question_group_id' => $group->id]) as $q) {
                $test->questions()->attach($q->id, ['position' => ++$position]);
            }
        }

        $this->postJson("/api/tests/{$test->slug}/attempts", ['section' => 'mini'])->assertCreated()->assertJsonCount(4, 'questions');
    }

    public function test_section_must_be_known_and_have_questions(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $test = Test::factory()->create();
        $test->questions()->attach(Question::factory()->create()->id, ['position' => 1]);

        $this->postJson("/api/tests/{$test->slug}/attempts", ['section' => 'abc'])->assertUnprocessable();
        $this->postJson("/api/tests/{$test->slug}/attempts", ['section' => 'lc'])->assertUnprocessable();
    }
}
