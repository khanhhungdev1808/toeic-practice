<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\QuestionGroup;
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

    public function test_part3_dialogue_is_split_by_speaker_without_narrator_or_answers(): void
    {
        $group = QuestionGroup::create([
            'code' => 'g-test', 'part' => 3,
            'transcript' => "N: Questions 32 through 34 refer to the following conversation.\nW: Hi Marcus, is the order placed?\nM: Not yet.\nW1: Thanks.",
            'translation' => 'W: Chào Marcus',
        ]);
        Question::factory()->create(['part' => 3, 'question_group_id' => $group->id, 'answer' => 'C', 'explanation' => 'Lý do chọn C']);

        $res = $this->getJson("/api/practice/dictation/group/{$group->id}")->assertOk();
        $res->assertJsonCount(3, 'data.lines')
            ->assertJsonPath('data.lines.0', ['kind' => 'speaker', 'label' => 'W', 'text' => 'Hi Marcus, is the order placed?'])
            ->assertJsonPath('data.lines.1.label', 'M')
            ->assertJsonPath('data.lines.2.label', 'W');

        $body = $res->getContent();
        $this->assertStringNotContainsString('Questions 32', $body);
        $this->assertStringNotContainsString('Chào', $body);
        $this->assertStringNotContainsString('Lý do', $body);
    }

    public function test_intro_line_without_prefix_is_skipped(): void
    {
        $group = QuestionGroup::create([
            'code' => 'g-p4', 'part' => 4,
            'transcript' => "Questions 71 through 73 refer to the following talk.\nGood morning, everyone. Welcome to the tour.",
        ]);

        $this->getJson("/api/practice/dictation/group/{$group->id}")->assertOk()
            ->assertJsonCount(1, 'data.lines')
            ->assertJsonPath('data.lines.0', ['kind' => 'speaker', 'label' => null, 'text' => 'Good morning, everyone. Welcome to the tour.']);
    }

    public function test_dialogue_only_for_part3_and_4(): void
    {
        $p6 = QuestionGroup::create(['code' => 'g-p6', 'part' => 6, 'transcript' => 'W: text']);
        $this->getJson("/api/practice/dictation/group/{$p6->id}")->assertNotFound();
    }
}
