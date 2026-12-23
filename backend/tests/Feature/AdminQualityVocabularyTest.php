<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\QuestionReport;
use App\Models\Test;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminQualityVocabularyTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
    }

    public function test_learner_reports_once_and_admin_resolves(): void
    {
        $question = Question::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/questions/{$question->id}/report", ['reason' => 'answer'])->assertCreated();
        $this->postJson("/api/questions/{$question->id}/report", ['reason' => 'text', 'note' => 'Sai chính tả'])->assertCreated();
        $this->assertDatabaseCount('question_reports', 1);
        $this->getJson('/api/admin/quality')->assertForbidden();

        $this->actingAsAdmin();
        $this->getJson('/api/admin/quality')->assertOk()->assertJsonPath('data.reports.0.note', 'Sai chính tả');
        $this->putJson('/api/admin/reports/'.QuestionReport::first()->id.'/resolve')->assertNoContent();
        $this->getJson('/api/admin/quality')->assertJsonCount(0, 'data.reports');
    }

    public function test_questions_most_people_get_wrong_are_listed(): void
    {
        $question = Question::factory()->create(['answer' => 'A']);
        $test = Test::factory()->create();
        foreach (User::factory()->count(5)->create() as $user) {
            $attempt = $test->attempts()->create(['user_id' => $user->id, 'started_at' => now(), 'deadline_at' => now(), 'total_questions' => 1]);
            $attempt->answers()->create(['question_id' => $question->id, 'selected' => 'B', 'is_correct' => false]);
        }
        $this->actingAsAdmin();

        $this->getJson('/api/admin/quality')->assertOk()
            ->assertJsonPath('data.suspicious.0.wrong', 5)
            ->assertJsonPath('data.suspicious.0.top_choice', 'B');
    }

    public function test_admin_manages_topics_and_imports_words_from_csv(): void
    {
        $this->actingAsAdmin();
        $this->postJson('/api/admin/topics', ['name' => 'Du lịch'])->assertCreated()->assertJsonPath('data.slug', 'du-lich');
        $topic = Topic::where('slug', 'du-lich')->first();
        $topic->words()->create(['word' => 'Hotel', 'meaning' => 'cũ']);

        $csv = "\xEF\xBB\xBFword;meaning;band\nhotel;khách sạn;450\nflight;chuyến bay;\n;thiếu từ;450\n";
        $this->post("/api/admin/topics/{$topic->id}/import", ['file' => UploadedFile::fake()->createWithContent('a.csv', $csv)], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('data.created', 1)->assertJsonPath('data.updated', 1)->assertJsonPath('data.skipped', [4]);

        $this->assertDatabaseHas('words', ['topic_id' => $topic->id, 'meaning' => 'khách sạn']);
    }

    public function test_students_cannot_edit_vocabulary(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/admin/topics', ['name' => 'x'])->assertForbidden();
        $this->postJson('/api/admin/words', ['word' => 'x'])->assertForbidden();
    }
}
