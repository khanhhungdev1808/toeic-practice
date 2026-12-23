<?php

namespace Tests\Feature;

use App\Models\Topic;
use App\Models\User;
use App\Models\Word;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LeitnerReviewTest extends TestCase
{
    use RefreshDatabase;

    private function word(): Word
    {
        $topic = Topic::create(['slug' => 'office', 'name' => 'Văn phòng']);

        return Word::create(['topic_id' => $topic->id, 'word' => 'deadline', 'meaning' => 'hạn chót']);
    }

    public function test_remembering_moves_word_up_one_box_and_schedules_review(): void
    {
        $user = User::factory()->create();
        $word = $this->word();

        $this->actingAs($user)->postJson("/api/words/{$word->id}/review", ['remembered' => true])
            ->assertOk()->assertJson(['box' => 1, 'status' => 'learning']);
        $res = $this->actingAs($user)->postJson("/api/words/{$word->id}/review", ['remembered' => true])
            ->assertOk()->assertJson(['box' => 2]);

        // hộp 2 chờ 2 ngày. API trả giờ UTC nên đổi về múi giờ của app trước khi so ngày,
        // nếu không test sẽ lệch 1 ngày khi chạy lúc 0h–7h sáng giờ Việt Nam.
        $next = Carbon::parse($res->json('next_review_at'))->setTimezone(config('app.timezone'));
        $this->assertSame(now()->addDays(2)->toDateString(), $next->toDateString());
    }

    public function test_forgetting_sends_word_back_to_box_one(): void
    {
        $user = User::factory()->create();
        $word = $this->word();
        $this->actingAs($user)->putJson("/api/words/{$word->id}/progress", ['status' => 'known'])->assertJson(['box' => 5, 'status' => 'known']);

        $this->actingAs($user)->postJson("/api/words/{$word->id}/review", ['remembered' => false])
            ->assertOk()->assertJson(['box' => 1, 'status' => 'learning']);
    }

    public function test_session_returns_due_words_first(): void
    {
        $user = User::factory()->create();
        $word = $this->word();
        $this->actingAs($user)->postJson("/api/words/{$word->id}/review", ['remembered' => false]);

        // chưa tới hạn: không nằm trong danh sách ôn
        $this->actingAs($user)->getJson('/api/words/session')->assertJsonPath('meta.review', 0);

        // sang ngày hôm sau thì đến hạn
        $this->travel(1)->days();
        $this->actingAs($user)->getJson('/api/words/session')
            ->assertJsonPath('meta.review', 1)
            ->assertJsonPath('data.0.id', $word->id)
            ->assertJsonPath('data.0.box', 1);
    }

    public function test_review_requires_login_and_valid_payload(): void
    {
        $word = $this->word();
        $this->postJson("/api/words/{$word->id}/review", ['remembered' => true])->assertUnauthorized();
        $this->actingAs(User::factory()->create())->postJson("/api/words/{$word->id}/review", [])->assertStatus(422);
    }
}
