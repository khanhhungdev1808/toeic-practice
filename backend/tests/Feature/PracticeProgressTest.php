<?php

namespace Tests\Feature;

use App\Models\Attempt;
use App\Models\Question;
use App\Models\Test;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Câu luyện tập được lưu và tính vào Tiến độ; điểm dự đoán theo quy tắc của trang gốc */
class PracticeProgressTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_practice_is_not_stored_but_user_practice_is(): void
    {
        $q = Question::factory()->create(['answer' => 'B']);

        $this->postJson('/api/practice/check', ['question_id' => $q->id, 'selected' => 'A'])->assertOk();
        $this->assertDatabaseCount('practice_answers', 0);

        Sanctum::actingAs($user = User::factory()->create());
        $this->postJson('/api/practice/check', ['question_id' => $q->id, 'selected' => 'B'])->assertOk()->assertJsonPath('correct', true);
        $this->assertDatabaseHas('practice_answers', ['user_id' => $user->id, 'question_id' => $q->id, 'is_correct' => true]);

        $stats = $this->getJson('/api/me/stats')->assertOk();
        $stats->assertJsonPath('questions_answered', 1)->assertJsonPath('accuracy', 100)->assertJsonPath('today.practice_answers', 1);
        $this->assertContains(today()->toDateString(), $stats->json('activity_days'));
    }

    public function test_prediction_needs_fifty_answers_and_uses_score_table(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $listening = Question::factory()->listening()->create(['answer' => 'A']);
        $reading = Question::factory()->create(['answer' => 'A']);

        // 49 câu: chưa đủ dữ liệu
        foreach (range(1, 49) as $i) {
            $this->postJson('/api/practice/check', ['question_id' => $i % 2 ? $listening->id : $reading->id, 'selected' => 'A']);
        }
        $this->getJson('/api/me/stats')->assertJsonPath('predicted', null);

        // Câu thứ 50 (sai): Nghe 25/25 = 100%, Đọc 24/25 = 96% => 495 + 480
        $this->postJson('/api/practice/check', ['question_id' => $reading->id, 'selected' => 'B']);
        $this->getJson('/api/me/stats')
            ->assertJsonPath('predicted.source', 'practice')
            ->assertJsonPath('predicted.listening', 495)
            ->assertJsonPath('predicted.reading', 480)
            ->assertJsonPath('predicted.score', 975);
    }

    public function test_prediction_ignores_full_test_with_too_few_answers(): void
    {
        Sanctum::actingAs($user = User::factory()->create());
        $make = fn (int $answered, int $score, string $at) => Attempt::create([
            'user_id' => $user->id, 'test_id' => Test::factory()->create()->id, 'started_at' => $at, 'deadline_at' => $at,
            'submitted_at' => $at, 'total_questions' => 200, 'answered_count' => $answered,
            'listening_score' => $score / 2, 'reading_score' => $score / 2, 'total_score' => $score,
        ]);
        $make(180, 600, now()->subDay()->toDateTimeString()); // 90% câu: hợp lệ
        $make(6, 20, now()->toDateTimeString());              // mới hơn nhưng chỉ làm 6 câu: bỏ qua

        $this->getJson('/api/me/stats')
            ->assertJsonPath('predicted.source', 'full')
            ->assertJsonPath('predicted.score', 600)
            ->assertJsonPath('latest_score', 600);
    }
}
