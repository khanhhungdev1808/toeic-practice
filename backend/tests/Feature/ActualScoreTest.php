<?php

namespace Tests\Feature;

use App\Models\ActualScore;
use App\Models\Attempt;
use App\Models\Test;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ActualScoreTest extends TestCase
{
    use RefreshDatabase;

    /** Tạo nhanh một bài thi thử đã nộp với tổng điểm cho trước */
    private function mockAttempt(User $user, int $total, string $at): void
    {
        Attempt::create([
            'user_id' => $user->id, 'test_id' => Test::factory()->create()->id,
            'started_at' => $at, 'deadline_at' => $at, 'submitted_at' => $at, 'total_questions' => 200, 'answered_count' => 200,
            'listening_score' => $total / 2, 'reading_score' => $total / 2, 'total_score' => $total,
        ]);
    }

    public function test_store_snapshots_prediction_and_keeps_it_on_update(): void
    {
        Sanctum::actingAs($user = User::factory()->create());
        $this->mockAttempt($user, 600, now()->subDays(10)->toDateTimeString());
        $this->mockAttempt($user, 700, now()->toDateTimeString()); // sau ngày thi: không được dùng làm dự đoán

        $date = now()->subDays(3)->toDateString();
        $this->postJson('/api/me/actual-scores', ['exam_date' => $date, 'total_score' => 650, 'listening_score' => 350, 'reading_score' => 300])
            ->assertCreated()
            ->assertJsonPath('data.predicted_score', 600)
            ->assertJsonPath('data.difference', 50);

        // Nhập lại cùng ngày: sửa điểm, dự đoán giữ nguyên dù đã có bài thi thử mới
        $this->postJson('/api/me/actual-scores', ['exam_date' => $date, 'total_score' => 680])
            ->assertOk()->assertJsonPath('data.predicted_score', 600)->assertJsonPath('data.difference', 80);

        $this->getJson('/api/me/actual-scores')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('accuracy.sample', 1)
            ->assertJsonPath('accuracy.mean_abs_error', null); // chưa đủ 20 người
    }

    public function test_validation(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/me/actual-scores', ['exam_date' => now()->addDay()->toDateString(), 'total_score' => 653])
            ->assertUnprocessable()->assertJsonValidationErrors(['exam_date', 'total_score']);
        $this->postJson('/api/me/actual-scores', ['exam_date' => now()->toDateString(), 'total_score' => 600, 'listening_score' => 300, 'reading_score' => 200])
            ->assertUnprocessable()->assertJsonValidationErrors('total_score');
    }

    public function test_accuracy_published_after_enough_users_and_owner_only_delete(): void
    {
        foreach (range(1, 20) as $i) {
            ActualScore::create(['user_id' => User::factory()->create()->id, 'exam_date' => now()->toDateString(), 'total_score' => 600, 'predicted_score' => $i % 2 ? 560 : 640]);
        }
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/me/actual-scores')->assertJsonPath('accuracy.sample', 20)->assertJsonPath('accuracy.mean_abs_error', 40);

        $this->deleteJson('/api/me/actual-scores/'.ActualScore::first()->id)->assertNotFound();

        // bản công khai cho phòng chờ thi: không cần đăng nhập, chỉ có số tổng hợp
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/score/accuracy')->assertOk()->assertExactJson(['sample' => 20, 'min_sample' => 20, 'mean_abs_error' => 40]);
    }
}
