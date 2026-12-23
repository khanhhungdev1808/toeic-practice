<?php

namespace Tests\Feature;

use App\Models\MistakeReview;
use App\Models\Question;
use App\Models\Test;
use App\Models\User;
use App\Services\MistakeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MistakeReviewTest extends TestCase
{
    use RefreshDatabase;

    private function wrongOf(Question $q): string
    {
        return collect(['A', 'B', 'C', 'D'])->first(fn ($l) => $l !== $q->answer);
    }

    /** Làm sai 1 câu trong đề → câu đó vào hộp 1, đến hạn ôn */
    private function failOne(): Question
    {
        $test = Test::factory()->withQuestions(2)->create();
        [$q1, $q2] = $test->questions;
        $id = $this->postJson("/api/tests/{$test->slug}/attempts")->json('attempt.id');
        $this->postJson("/api/attempts/$id/submit", ['answers' => [$q1->id => $this->wrongOf($q1), $q2->id => $q2->answer]])->assertOk();

        return $q1;
    }

    public function test_wrong_answer_enters_box_one_and_is_due(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $q = $this->failOne();

        $this->getJson('/api/me/mistakes')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $q->id)
            ->assertJsonPath('data.0.review.box', 1)
            ->assertJsonPath('data.0.review.due', true)
            ->assertJsonPath('due', 1);
    }

    public function test_review_moves_box_and_mastery_after_top_box(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $q = $this->failOne();

        // Đúng: lên hộp 2, chưa đến hạn nữa
        $this->postJson("/api/me/mistakes/{$q->id}/review", ['selected' => $q->answer])->assertOk()
            ->assertJsonPath('correct', true)->assertJsonPath('box', 2)->assertJsonPath('due', false);

        // Sai: về hộp 1, wrong_count tăng
        $this->postJson("/api/me/mistakes/{$q->id}/review", ['selected' => $this->wrongOf($q)])->assertOk()
            ->assertJsonPath('correct', false)->assertJsonPath('box', 1)->assertJsonPath('wrong_count', 2);

        // Đúng liên tiếp tới hộp 5, đúng thêm lần nữa thì nắm vững
        foreach (range(1, 4) as $_) {
            $this->postJson("/api/me/mistakes/{$q->id}/review", ['selected' => $q->answer]);
        }
        $this->postJson("/api/me/mistakes/{$q->id}/review", ['selected' => $q->answer])->assertJsonPath('mastered', true);

        // Làm sai lại trong một đề mới → quay về hộp 1, bỏ nắm vững
        app(MistakeService::class)->recordWrong(auth()->user(), [$q->id]);
        $this->assertNull(MistakeReview::first()->mastered_at);
        $this->assertSame(1, MistakeReview::first()->box);
    }

    public function test_manual_mastered_toggle_and_validation(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $q = $this->failOne();

        $this->putJson("/api/me/mistakes/{$q->id}", ['mastered' => true])->assertOk()->assertJsonPath('mastered', true);
        $this->getJson('/api/me/mistakes')->assertJsonPath('due', 0)->assertJsonPath('parts', []);
        $this->putJson("/api/me/mistakes/{$q->id}", ['mastered' => false])->assertOk()->assertJsonPath('due', true);
        $this->postJson("/api/me/mistakes/{$q->id}/review", ['selected' => 'E'])->assertUnprocessable();
    }

    public function test_cannot_toggle_question_not_in_own_notebook(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $q = $this->failOne();

        Sanctum::actingAs(User::factory()->create());
        $this->putJson("/api/me/mistakes/{$q->id}", ['mastered' => true])->assertNotFound();
        $this->getJson('/api/me/mistakes')->assertJsonCount(0, 'data');
    }

    public function test_tips_saved_and_results_are_stored_per_user(): void
    {
        $q = Question::factory()->create(['tip' => 'Nhìn từ loại']);
        Sanctum::actingAs($user = User::factory()->create());

        $this->putJson("/api/me/tips/{$q->id}", ['saved' => true])->assertOk()->assertJsonPath('saved', true);
        $this->putJson("/api/me/tips/{$q->id}", ['result' => 'verified'])->assertOk()->assertJsonPath('saved', true);
        $this->getJson('/api/me/tips')->assertOk()
            ->assertJsonPath('saved', [$q->id])
            ->assertJsonPath("results.{$q->id}", 'verified');
        $this->putJson("/api/me/tips/{$q->id}", ['result' => 'wrong'])->assertUnprocessable();

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/me/tips')->assertJsonPath('saved', []);
    }
}
