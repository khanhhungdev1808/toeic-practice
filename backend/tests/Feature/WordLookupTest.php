<?php

namespace Tests\Feature;

use App\Models\Topic;
use App\Models\User;
use App\Models\Word;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Tra nhiều từ một lúc cho "Ôn từ trong bài" (Part 7) */
class WordLookupTest extends TestCase
{
    use RefreshDatabase;

    private function seedWords(): void
    {
        $topic = Topic::create(['slug' => 'travel', 'name' => 'Du lịch']);
        foreach (['flight' => 'chuyến bay', 'client' => 'khách hàng', 'invoice' => 'hoá đơn'] as $w => $m) {
            Word::create(['topic_id' => $topic->id, 'word' => $w, 'meaning' => $m]);
        }
    }

    public function test_lookup_returns_only_words_in_the_bank_ignoring_case(): void
    {
        $this->seedWords();

        $data = $this->postJson('/api/words/lookup', ['words' => ['Flight', 'CLIENT', 'snowstorm', 'flight']])
            ->assertOk()->json('data');

        $this->assertEqualsCanonicalizing(['flight', 'client'], array_column($data, 'word'));
    }

    public function test_lookup_includes_learning_status_when_logged_in(): void
    {
        $this->seedWords();
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $flight = Word::where('word', 'flight')->first();
        $this->putJson("/api/words/{$flight->id}/progress", ['status' => 'learning'])->assertOk();

        $data = $this->postJson('/api/words/lookup', ['words' => ['flight']])->assertOk()->json('data');
        $this->assertSame('learning', $data[0]['status']);
    }

    public function test_lookup_validates_input(): void
    {
        $this->postJson('/api/words/lookup', [])->assertUnprocessable();
        $this->postJson('/api/words/lookup', ['words' => array_fill(0, 301, 'a')])->assertUnprocessable();
    }
}
