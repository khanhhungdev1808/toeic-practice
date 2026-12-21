<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\QuestionGroup;
use App\Models\Test;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Các API cho giao diện mới: mục tiêu, luyện theo Part, từ vựng, sổ tay câu sai, chuỗi ngày học */
class LearningApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_goal(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/me', ['target_score' => 650, 'daily_minutes' => 45, 'exam_date' => now()->addMonth()->toDateString()])
            ->assertOk()
            ->assertJsonPath('data.target_score', 650)
            ->assertJsonPath('data.daily_minutes', 45);

        $this->putJson('/api/me', ['target_score' => 123])->assertUnprocessable();
        $this->putJson('/api/me', ['exam_date' => now()->subDay()->toDateString()])->assertUnprocessable();
    }

    public function test_part_practice_for_single_questions_hides_answers(): void
    {
        Question::factory(12)->create();

        $data = $this->getJson('/api/practice/part/5?size=4')->assertOk()->json('data');
        $this->assertCount(4, $data);
        $this->assertArrayNotHasKey('answer', $data[0]);
    }

    public function test_part_practice_for_groups_returns_whole_groups(): void
    {
        foreach (range(1, 3) as $i) {
            $group = QuestionGroup::create(['code' => "g$i", 'part' => 7, 'passage' => "Đoạn $i"]);
            Question::factory(2)->create(['part' => 7, 'question_group_id' => $group->id]);
        }

        $data = $this->getJson('/api/practice/part/7?size=2')->assertOk()->json('data');
        $this->assertCount(4, $data); // 2 nhóm x 2 câu
        $this->assertNotNull($data[0]['group']['passage']);
        $this->assertArrayNotHasKey('transcript', $data[0]['group']);
    }

    public function test_word_library_search_and_session(): void
    {
        $topic = Topic::create(['slug' => 'finance', 'name' => 'Tài chính']);
        $budget = $topic->words()->create(['word' => 'budget', 'meaning' => 'ngân sách']);
        $topic->words()->create(['word' => 'invoice', 'meaning' => 'hóa đơn']);
        $topic->words()->create(['word' => 'audit', 'meaning' => 'kiểm toán']);

        $this->getJson('/api/words?search=bud')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.topic.name', 'Tài chính');
        $this->getJson('/api/words?search=hóa')->assertOk()->assertJsonPath('data.0.word', 'invoice');
        $this->getJson('/api/words/random?limit=4')->assertOk()->assertJsonCount(3, 'data');

        // từ "đang học" đã đến hạn ôn (lịch Leitner) phải được đưa vào phiên, đứng trước từ mới
        $user = User::factory()->create();
        $user->words()->attach($budget->id, ['status' => 'learning', 'box' => 1, 'last_reviewed_at' => now()->subDay(), 'next_review_at' => now()->subMinute()]);
        Sanctum::actingAs($user);

        $res = $this->getJson('/api/words/session?limit=2')->assertOk();
        $res->assertJsonPath('data.0.word', 'budget')->assertJsonPath('meta.review', 1)->assertJsonPath('meta.new', 1);
    }

    public function test_stats_count_streak_and_mistakes_list_wrong_answers(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $test = Test::factory()->withQuestions(3)->create();
        [$q1, $q2, $q3] = $test->questions;
        $wrong = collect(['A', 'B', 'C', 'D'])->first(fn ($l) => $l !== $q1->answer);

        $id = $this->postJson("/api/tests/{$test->slug}/attempts")->json('attempt.id');
        $this->postJson("/api/attempts/$id/submit", ['answers' => [
            $q1->id => $wrong, $q2->id => $q2->answer, $q3->id => null,
        ]])->assertOk();

        $this->getJson('/api/me/stats')->assertOk()
            ->assertJsonPath('streak', 1)
            ->assertJsonPath('today.attempts', 1)
            ->assertJsonPath('activity_days.0', today()->toDateString());

        // chỉ câu chọn sai, không tính câu đúng và câu bỏ trống
        $this->getJson('/api/me/mistakes')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $q1->id)
            ->assertJsonPath('data.0.selected', $wrong)
            ->assertJsonPath('data.0.answer', $q1->answer);
    }

    public function test_tests_list_marks_unfinished_attempt(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $test = Test::factory()->withQuestions(1)->create();
        $this->getJson('/api/tests')->assertJsonPath('data.0.in_progress', false);

        $this->postJson("/api/tests/{$test->slug}/attempts");
        $this->getJson('/api/tests')->assertJsonPath('data.0.in_progress', true);
    }

    public function test_tips_filter_keeps_part_filter_when_searching(): void
    {
        Question::factory()->create(['part' => 5, 'tip' => 'Nhìn từ loại sau mạo từ']);
        Question::factory()->create(['part' => 7, 'tip' => 'Nhìn từ khóa trong câu hỏi']);
        Question::factory()->create(['part' => 5, 'tip' => null]);

        $this->getJson('/api/questions?has_tip=1&part=5&search=Nhìn')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/questions?has_tip=1')->assertOk()->assertJsonCount(2, 'data');
    }
}
