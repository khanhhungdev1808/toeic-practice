<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\User;
use App\Services\MistakeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Đánh dấu câu để ôn lại: vào Sổ tay, bỏ đánh dấu thì không làm mất câu đã từng sai */
class BookmarkTest extends TestCase
{
    use RefreshDatabase;

    public function test_bookmarked_question_appears_in_notebook_and_list(): void
    {
        $user = User::factory()->create();
        $q = Question::factory()->create(['part' => 5]);

        $this->actingAs($user)->putJson("/api/me/bookmarks/{$q->id}", ['saved' => true])->assertOk();

        $this->getJson('/api/me/bookmarks')->assertOk()->assertExactJson(['data' => [$q->id]]);
        $this->getJson('/api/me/mistakes')->assertOk()
            ->assertJsonPath('data.0.id', $q->id)
            ->assertJsonPath('data.0.review.bookmarked', true)
            ->assertJsonPath('data.0.review.wrong_count', 0)
            ->assertJsonPath('data.0.review.due', true);
    }

    public function test_unbookmark_removes_only_questions_never_answered_wrong(): void
    {
        $user = User::factory()->create();
        [$fresh, $wrong] = Question::factory()->count(2)->create(['part' => 5]);
        app(MistakeService::class)->recordWrong($user, [$wrong->id]);

        $this->actingAs($user);
        foreach ([$fresh, $wrong] as $q) {
            $this->putJson("/api/me/bookmarks/{$q->id}", ['saved' => true])->assertOk();
            $this->putJson("/api/me/bookmarks/{$q->id}", ['saved' => false])->assertOk();
        }

        $this->assertDatabaseMissing('mistake_reviews', ['user_id' => $user->id, 'question_id' => $fresh->id]);
        $this->assertDatabaseHas('mistake_reviews', ['user_id' => $user->id, 'question_id' => $wrong->id, 'bookmarked_at' => null, 'wrong_count' => 1]);
        $this->getJson('/api/me/bookmarks')->assertExactJson(['data' => []]);
    }

    public function test_guest_cannot_bookmark_and_answer_is_not_leaked(): void
    {
        $q = Question::factory()->create(['part' => 5, 'answer' => 'C']);
        $this->putJson("/api/me/bookmarks/{$q->id}", ['saved' => true])->assertUnauthorized();

        $user = User::factory()->create();
        $body = $this->actingAs($user)->putJson("/api/me/bookmarks/{$q->id}", ['saved' => true])->getContent();
        $this->assertStringNotContainsString('answer', $body);
    }
}
