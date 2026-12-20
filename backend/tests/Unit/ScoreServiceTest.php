<?php

namespace Tests\Unit;

use App\Services\ScoreService;
use PHPUnit\Framework\TestCase;

class ScoreServiceTest extends TestCase
{
    public function test_scores_stay_within_toeic_range(): void
    {
        $s = new ScoreService;

        $this->assertSame(5, $s->reading(0, 100));
        $this->assertSame(495, $s->reading(100, 100));
        $this->assertSame(495, $s->listening(96, 100));
        $this->assertNull($s->listening(0, 0));
    }

    public function test_score_increases_with_correct_answers_and_is_multiple_of_five(): void
    {
        $s = new ScoreService;
        $prev = 0;
        for ($c = 0; $c <= 100; $c++) {
            $score = $s->reading($c, 100);
            $this->assertGreaterThanOrEqual($prev, $score);
            $this->assertSame(0, $score % 5);
            $prev = $score;
        }
    }

    public function test_partial_test_is_scaled_to_100_questions(): void
    {
        $s = new ScoreService;
        // 15/30 câu đúng = 50% => giống 50/100
        $this->assertSame($s->reading(50, 100), $s->reading(15, 30));
    }
}
