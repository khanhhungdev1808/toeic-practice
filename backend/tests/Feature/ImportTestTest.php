<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\QuestionGroup;
use App\Models\Test;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ImportTestTest extends TestCase
{
    use RefreshDatabase;

    private string $tmp;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        // copy đề mẫu ra thư mục tạm để test có thể sửa file mà không ảnh hưởng dữ liệu thật
        $this->tmp = sys_get_temp_dir().'/toeic-import-'.uniqid();
        File::copyDirectory(database_path('data/example-test'), $this->tmp);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmp);
        parent::tearDown();
    }

    private function editJson(callable $fn): void
    {
        $data = json_decode(file_get_contents("$this->tmp/test.json"), true);
        file_put_contents("$this->tmp/test.json", json_encode($fn($data)));
    }

    public function test_import_creates_test_questions_groups_and_files(): void
    {
        $this->artisan('toeic:import', ['path' => $this->tmp])->assertSuccessful();

        $test = Test::where('slug', 'de-mau-7-part')->firstOrFail();
        $this->assertSame(17, $test->questions()->count());
        $this->assertSame(4, QuestionGroup::count());

        // câu 4-6 cùng một nhóm Part 3, đúng thứ tự
        $q4 = Question::where('code', 'de-mau-7-part-q4')->first();
        $this->assertSame(3, $q4->group->part);
        $this->assertSame(3, $q4->group->questions()->count());
        Storage::disk('public')->assertExists($q4->group->audio_path);

        // Part 2 có 3 lựa chọn, tự tạo khi không ghi choices
        $this->assertSame(['A', 'B', 'C'], Question::where('code', 'de-mau-7-part-q2')->first()->choices->pluck('label')->all());
    }

    public function test_running_twice_does_not_duplicate(): void
    {
        $this->artisan('toeic:import', ['path' => $this->tmp])->assertSuccessful();
        $this->artisan('toeic:import', ['path' => $this->tmp])->assertSuccessful();

        $this->assertSame(17, Question::count());
        $this->assertSame(4, QuestionGroup::count());
        $this->assertSame(1, Test::count());
    }

    public function test_removed_questions_are_deleted_on_reimport(): void
    {
        $this->artisan('toeic:import', ['path' => $this->tmp])->assertSuccessful();
        $this->editJson(function ($d) {
            array_pop($d['items']);           // bỏ nhóm Part 7 (2 câu)
            $d['expected_questions'] = 15;

            return $d;
        });
        $this->artisan('toeic:import', ['path' => $this->tmp])->assertSuccessful();

        $this->assertSame(15, Question::count());
        $this->assertSame(3, QuestionGroup::count());
    }

    public function test_dry_run_writes_nothing(): void
    {
        $this->artisan('toeic:import', ['path' => $this->tmp, '--dry-run' => true])->assertSuccessful();
        $this->assertSame(0, Test::count());
    }

    public function test_invalid_data_is_reported_and_nothing_is_written(): void
    {
        $this->editJson(function ($d) {
            $d['items'][0]['answer'] = 'E';                 // đáp án sai
            unset($d['items'][1]['audio']);                 // Part 2 thiếu audio
            $d['items'][3]['group']['audio'] = 'audio/khong-co.mp3'; // file không tồn tại

            return $d;
        });

        $this->artisan('toeic:import', ['path' => $this->tmp])
            ->expectsOutputToContain('Câu 1: answer phải là một trong A, B, C, D.')
            ->expectsOutputToContain('Câu 2: Part 2 cần file audio.')
            ->expectsOutputToContain('không tìm thấy file audio/khong-co.mp3')
            ->assertFailed();

        $this->assertSame(0, Question::count());
    }

    public function test_exam_hides_transcript_but_review_shows_it(): void
    {
        $this->artisan('toeic:import', ['path' => $this->tmp])->assertSuccessful();
        Sanctum::actingAs(User::factory()->create());

        $start = $this->postJson('/api/tests/de-mau-7-part/attempts')->assertCreated();
        $q4 = $start->json('questions.3');
        $this->assertSame(3, $q4['group']['part']);
        $this->assertArrayHasKey('audio_url', $q4['group']);
        $this->assertArrayNotHasKey('transcript', $q4['group']);
        $this->assertArrayNotHasKey('transcript', $start->json('questions.0'));

        $id = $start->json('attempt.id');
        $this->postJson("/api/attempts/$id/submit", ['answers' => []])->assertOk()
            ->assertJsonPath('data.listening_correct', 0)
            ->assertJsonPath('data.reading_correct', 0);

        $review = $this->getJson("/api/attempts/$id")->assertOk();
        $this->assertStringContainsString('office chairs', $review->json('questions.3.group.transcript'));
        $this->assertStringContainsString('watering', $review->json('questions.0.transcript'));
    }
}
