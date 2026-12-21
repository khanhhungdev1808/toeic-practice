<?php

namespace Tests\Feature;

use App\Models\Question;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Chép chính tả Part 1, 2: lấy các câu của lời thoại mà không lộ đáp án */
class DictationTest extends TestCase
{
    use RefreshDatabase;

    public function test_part2_transcript_is_split_into_prompt_and_options(): void
    {
        $q = Question::factory()->create([
            'part' => 2,
            'answer' => 'A',
            'transcript' => "Question: Where is the meeting?\n(A) In room B.\n(B) At noon.\n(C) Yes, I did.",
            'translation' => 'Cuộc họp ở đâu?',
            'explanation' => 'Hỏi Where nên chọn địa điểm.',
        ]);

        $res = $this->getJson("/api/practice/dictation/{$q->id}")->assertOk();
        $res->assertJsonCount(4, 'data.lines')
            ->assertJsonPath('data.lines.0', ['kind' => 'prompt', 'label' => null, 'text' => 'Where is the meeting?'])
            ->assertJsonPath('data.lines.1', ['kind' => 'option', 'label' => 'A', 'text' => 'In room B.']);

        // Không được kèm đáp án, bản dịch hay lời giải
        $body = $res->getContent();
        $this->assertStringNotContainsString('answer', $body);
        $this->assertStringNotContainsString('Cuộc họp', $body);
        $this->assertStringNotContainsString('Hỏi Where', $body);
    }

    public function test_only_listening_parts_with_transcript_are_available(): void
    {
        $p5 = Question::factory()->create(['part' => 5, 'transcript' => '(A) text']);
        $noTranscript = Question::factory()->create(['part' => 1, 'transcript' => null]);

        $this->getJson("/api/practice/dictation/{$p5->id}")->assertNotFound();
        $this->getJson("/api/practice/dictation/{$noTranscript->id}")->assertNotFound();
    }
}
