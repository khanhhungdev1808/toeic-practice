<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudyPlanTest extends TestCase
{
    use RefreshDatabase;

    private function settings(array $override = []): array
    {
        return $override + ['current_score' => null, 'target_score' => 750, 'daily_minutes' => 30, 'exam_date' => null, 'days_per_week' => 7, 'priority_parts' => []];
    }

    public function test_guest_cannot_see_a_plan(): void
    {
        $this->getJson('/api/me/study-plan')->assertUnauthorized();
    }

    public function test_default_plan_has_30_days_with_a_baseline_test_on_day_two(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $res = $this->getJson('/api/me/study-plan')->assertOk()
            ->assertJsonCount(30, 'data.days')
            ->assertJsonPath('data.settings.target_score', 650)
            ->assertJsonPath('data.start_estimate', ['score' => 450, 'source' => 'guess']);
        $this->assertSame(['vocab', 'practice', 'listening'], array_column($res->json('data.days.0.tasks'), 'key'));
        $this->assertSame('mini', $res->json('data.days.1.tasks.0.section'));
    }

    public function test_exam_date_and_rest_days_shape_the_schedule(): void
    {
        $this->travelTo('2026-12-21 09:00'); // thứ Hai
        Sanctum::actingAs($user = User::factory()->create());

        $res = $this->putJson('/api/me/study-plan', $this->settings(['exam_date' => '2027-01-04', 'days_per_week' => 6, 'current_score' => 500]))->assertOk();
        $res->assertJsonCount(14, 'data.days')->assertJsonPath('data.days.6.rest', true)->assertJsonPath('data.start_estimate.score', 500);
        $this->assertSame(750, $user->fresh()->target_score);
    }

    public function test_task_is_marked_done_from_real_activity_and_does_not_change_during_the_day(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $q = Question::factory()->create(['answer' => 'A', 'category' => 'Word Form']);

        $before = $this->getJson('/api/me/study-plan')->json('data.days.0.tasks.1');
        $this->assertFalse($before['done']);
        foreach (range(1, 5) as $i) {
            $this->postJson('/api/practice/check', ['question_id' => $q->id, 'selected' => 'A'])->assertOk();
        }
        $after = $this->getJson('/api/me/study-plan')->json('data.days.0.tasks.1');
        $this->assertTrue($after['done']);
        $this->assertSame($before['title'], $after['title']);

        // Đổi cài đặt không làm mất ngày đã có nhiệm vụ hoàn thành
        $this->putJson('/api/me/study-plan', $this->settings(['daily_minutes' => 60]))->assertJsonPath('data.days.0.tasks.1.done', true);
    }

    public function test_reset_starts_again_and_invalid_settings_are_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/me/study-plan');
        $this->travel(3)->days();

        $this->postJson('/api/me/study-plan/reset')->assertOk()->assertJsonPath('data.settings.start_date', today()->toDateString());
        $this->putJson('/api/me/study-plan', $this->settings(['priority_parts' => [1, 2, 3, 4]]))->assertUnprocessable();
    }
}
