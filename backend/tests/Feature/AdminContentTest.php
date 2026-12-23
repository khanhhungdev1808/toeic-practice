<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\QuestionGroup;
use App\Models\Test;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminContentTest extends TestCase
{
    use RefreshDatabase;

    private function group(): QuestionGroup
    {
        return QuestionGroup::create(['code' => 'g1', 'part' => 3, 'transcript' => 'Old']);
    }

    public function test_students_cannot_use_admin_content_tools(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $group = $this->group();

        $this->getJson("/api/admin/groups/{$group->id}")->assertForbidden();
        $this->putJson("/api/admin/groups/{$group->id}", ['transcript' => 'x'])->assertForbidden();
        $this->getJson('/api/admin/question-bank')->assertForbidden();
    }

    public function test_admin_can_edit_the_shared_part_of_a_group_and_replace_audio(): void
    {
        Storage::fake('public');
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $group = $this->group();

        $this->post("/api/admin/groups/{$group->id}", ['_method' => 'PUT', 'transcript' => 'New', 'audio' => UploadedFile::fake()->create('a.mp3', 10, 'audio/mpeg')], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('data.transcript', 'New');

        Storage::disk('public')->assertExists($group->fresh()->audio_path);
    }

    public function test_question_bank_returns_whole_groups_and_reports_missing_data(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $group = $this->group();
        Question::factory()->create(['part' => 3, 'question_group_id' => $group->id, 'stem' => 'What is the man doing?']);
        Question::factory()->create(['part' => 3, 'question_group_id' => $group->id, 'stem' => 'Where are they?']);

        $res = $this->getJson('/api/admin/question-bank?search=doing')->assertOk()->assertJsonCount(1, 'data')->assertJsonCount(2, 'data.0');
        $this->assertContains('Thiếu audio', $res->json('data.0.0.issues'));
    }

    public function test_practising_a_hidden_test_returns_nothing(): void
    {
        $test = Test::factory()->create(['is_published' => false]);
        $test->questions()->attach(Question::factory()->create(['part' => 5]), ['position' => 1]);

        $this->getJson("/api/practice/part/5?test={$test->slug}")->assertOk()->assertJsonCount(0, 'data');
    }
}
