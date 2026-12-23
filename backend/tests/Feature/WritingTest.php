<?php

namespace Tests\Feature;

use App\Contracts\WritingGrader;
use App\Exceptions\WritingGraderException;
use App\Models\User;
use App\Models\WritingSubmission;
use App\Models\WritingTask;
use App\Models\WritingTranslation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WritingTest extends TestCase
{
    use RefreshDatabase;

    /** Bộ chấm giả: không gọi API thật (tốn tiền, cần mạng) */
    private function fakeGrader(?string $error = null): void
    {
        $this->app->instance(WritingGrader::class, new class($error) implements WritingGrader
        {
            public function __construct(private ?string $error) {}

            public function grade(WritingTask $task, array $answers): array
            {
                if ($this->error) {
                    throw new WritingGraderException($this->error);
                }

                return ['score' => 4, 'max' => $task->maxTotal(), 'level' => 'Khá', 'summary' => 'Tốt', 'items' => [], 'fixes' => [], 'tip' => 'Thêm ví dụ.'];
            }
        });
    }

    public function test_list_and_show_hide_sample(): void
    {
        $task = WritingTask::factory()->sentence()->create();

        $this->getJson('/api/writing/tasks')->assertOk()
            ->assertJsonPath('data.0.slug', $task->slug)
            ->assertJsonPath('data.0.last', null)
            ->assertJsonPath('meta.types.sentence.max_score', 3);

        $res = $this->getJson("/api/writing/tasks/{$task->slug}")->assertOk()
            ->assertJsonPath('data.content.items.0.words', ['woman', 'read'])
            ->assertJsonPath('data.max_total', 6);
        $this->assertStringNotContainsString('A woman is reading', $res->getContent());
        $this->assertArrayNotHasKey('sample', $res->json('data'));
    }

    public function test_guest_check_returns_checks_and_sample_without_saving(): void
    {
        $task = WritingTask::factory()->sentence()->create();

        $this->postJson("/api/writing/tasks/{$task->slug}/check", ['answers' => ['Two women are reading.', 'It is open. Nice.']])
            ->assertOk()
            ->assertJsonPath('checks.items.0.ok', true)
            ->assertJsonPath('checks.items.1.missing', ['table', 'on'])
            ->assertJsonPath('checks.items.1.one_sentence', false)
            ->assertJsonPath('sample.items.0.models.0', 'A woman is reading a book.');

        $this->assertDatabaseCount('writing_submissions', 0);
    }

    public function test_validation(): void
    {
        $task = WritingTask::factory()->create();
        $this->postJson("/api/writing/tasks/{$task->slug}/check", [])->assertUnprocessable()->assertJsonValidationErrors('answers');
    }

    public function test_submit_requires_login_and_saves(): void
    {
        $task = WritingTask::factory()->create();
        $this->postJson("/api/writing/tasks/{$task->slug}/submissions", ['answers' => ['x']])->assertUnauthorized();

        Sanctum::actingAs($user = User::factory()->create());
        $this->postJson("/api/writing/tasks/{$task->slug}/submissions", ['answers' => ['I think working from home saves time.'], 'duration_seconds' => 90])
            ->assertCreated()
            ->assertJsonPath('data.word_count', 7)
            ->assertJsonPath('data.checks.enough', false)
            ->assertJsonPath('sample.model', 'I agree because...');

        $this->assertDatabaseHas('writing_submissions', ['user_id' => $user->id, 'writing_task_id' => $task->id, 'duration_seconds' => 90]);
        $this->getJson('/api/writing/submissions')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_grade_saves_ai_result(): void
    {
        $this->fakeGrader();
        $task = WritingTask::factory()->email()->create();
        Sanctum::actingAs($user = User::factory()->create());
        $id = $this->postJson("/api/writing/tasks/{$task->slug}/submissions", ['answers' => ['Dear Ms. Lee, ...']])->json('data.id');

        $this->postJson("/api/writing/submissions/$id/grade")->assertOk()
            ->assertJsonPath('data.ai_score', 4)
            ->assertJsonPath('data.ai_max', 4)
            ->assertJsonPath('data.ai_feedback.tip', 'Thêm ví dụ.');
        $this->assertNotNull(WritingSubmission::find($id)->graded_at);

        // Danh sách đề hiện điểm AI gần nhất cho đúng người đó
        $this->getJson('/api/writing/tasks')->assertJsonPath('data.0.last.score', 4);
    }

    public function test_grade_error_returns_503_with_message(): void
    {
        $this->fakeGrader('Chưa cấu hình ANTHROPIC_API_KEY');
        $task = WritingTask::factory()->create();
        Sanctum::actingAs(User::factory()->create());
        $id = $this->postJson("/api/writing/tasks/{$task->slug}/submissions", ['answers' => ['Hello']])->json('data.id');

        $this->postJson("/api/writing/submissions/$id/grade")->assertStatus(503)
            ->assertJsonPath('message', 'Chưa cấu hình ANTHROPIC_API_KEY');
    }

    public function test_real_grader_without_key_gives_clear_message(): void
    {
        config(['services.anthropic.key' => null]);
        $task = WritingTask::factory()->create();
        Sanctum::actingAs(User::factory()->create());
        $id = $this->postJson("/api/writing/tasks/{$task->slug}/submissions", ['answers' => ['Hello']])->json('data.id');

        $this->postJson("/api/writing/submissions/$id/grade")->assertStatus(503)->assertJsonStructure(['message']);
    }

    public function test_other_users_submission_is_404(): void
    {
        $this->fakeGrader();
        $task = WritingTask::factory()->create();
        Sanctum::actingAs(User::factory()->create());
        $id = $this->postJson("/api/writing/tasks/{$task->slug}/submissions", ['answers' => ['Hello']])->json('data.id');

        Sanctum::actingAs(User::factory()->create());
        $this->getJson("/api/writing/submissions/$id")->assertNotFound();
        $this->postJson("/api/writing/submissions/$id/grade")->assertNotFound();
    }

    public function test_import_command(): void
    {
        $dir = 'storage/framework/testing/writing-import';
        @mkdir(base_path($dir), 0777, true);
        file_put_contents(base_path("$dir/writing.json"), json_encode([
            ['id' => 'essay-01', 'type' => 'essay', 'title' => 'Remote work', 'question' => 'Agree?', 'model' => 'Yes.', 'hints' => ['a'], 'phrases' => []],
            ['id' => 'sentence-1', 'type' => 'sentence', 'title' => 'Bộ 1', 'items' => [['image' => '/speaking/picture-99.jpg', 'words' => [['text' => 'man', 'forms' => ['man']]], 'tip' => 't', 'models' => ['A man.']]]],
            ['type' => 'oops'],
        ]));
        file_put_contents(base_path("$dir/translate.json"), json_encode([
            ['id' => 'tr-a2-1', 'level' => 'A2', 'topic' => 'Họp', 'vi' => 'Họp lúc 9 giờ.', 'keywords' => ['meeting'], 'modelEn' => 'The meeting is at 9.', 'tipVi' => 'at + giờ'],
            ['id' => 'tr-x', 'level' => 'C9', 'vi' => 'x', 'modelEn' => 'x'],
        ]));

        $this->artisan('toeic:import-writing', ['path' => $dir])->assertSuccessful();
        $e = WritingTask::where('slug', 'essay-01')->first();
        $this->assertSame('Yes.', $e->sample['model']);
        $this->assertSame(['a'], $e->content['hints']);
        $s = WritingTask::where('slug', 'sentence-1')->first();
        $this->assertSame(['A man.'], $s->sample['items'][0]['models']);
        $this->assertSame(['tr-a2-1'], WritingTranslation::pluck('slug')->all());
        $this->assertNull($s->content['items'][0]['image_path']); // thiếu tranh thì bỏ qua, không lỗi
        File::deleteDirectory(base_path($dir));
    }

    public function test_translation_list_hides_model_and_check_scores(): void
    {
        $t = WritingTranslation::factory()->create();

        $res = $this->getJson('/api/writing/translations')->assertOk()
            ->assertJsonPath('data.0.keywords', ['meeting', 'start'])
            ->assertJsonPath('meta.levels.A2', 'Cơ bản · A2');
        $this->assertStringNotContainsString('9:00 A.M.', $res->getContent());

        // câu mẫu tách thành 10 từ (the meeting will start at 9 00 a m tomorrow), câu trả lời trùng 5 → 50%
        $this->postJson("/api/writing/translations/{$t->slug}/check", ['answer' => 'The meeting will start tomorrow.'])
            ->assertOk()
            ->assertJsonPath('keyword_hits', 2)
            ->assertJsonPath('keyword_total', 2)
            ->assertJsonPath('model_en', 'The meeting will start at 9:00 A.M. tomorrow.')
            ->assertJsonPath('similarity', 50);

        $this->postJson("/api/writing/translations/{$t->slug}/check", [])->assertUnprocessable();
    }
}
