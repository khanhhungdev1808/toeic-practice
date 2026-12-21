<?php

namespace Tests\Feature;

use Tests\TestCase;

class ScoreTargetTest extends TestCase
{
    public function test_target_returns_even_split_reaching_the_score(): void
    {
        $res = $this->getJson('/api/score/target?score=650')->assertOk();
        $d = $res->json('data');

        $this->assertSame(650, $d['target']);
        $this->assertSame($d['correct_per_skill'] * 2, $d['total_correct']);
        // tổng điểm quy đổi phải đạt mục tiêu
        $this->assertGreaterThanOrEqual(650, $d['listening'] + $d['reading']);
    }

    public function test_higher_target_needs_more_correct_answers(): void
    {
        $low = $this->getJson('/api/score/target?score=450')->json('data.total_correct');
        $high = $this->getJson('/api/score/target?score=850')->json('data.total_correct');

        $this->assertGreaterThan($low, $high);
    }

    public function test_score_is_validated(): void
    {
        $this->getJson('/api/score/target?score=2000')->assertStatus(422);
        $this->getJson('/api/score/target')->assertStatus(422);
    }
}
