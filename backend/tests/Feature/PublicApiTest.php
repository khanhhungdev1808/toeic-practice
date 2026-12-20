<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\Test;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PublicApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_daily_practice_hides_answers_and_check_reveals_them(): void
    {
        Question::factory(6)->create();

        $questions = $this->getJson('/api/practice/daily')->assertOk()->json('data');
        $this->assertCount(5, $questions);
        $this->assertArrayNotHasKey('answer', $questions[0]);

        $q = Question::find($questions[0]['id']);
        $this->postJson('/api/practice/check', ['question_id' => $q->id, 'selected' => $q->answer])
            ->assertOk()->assertJsonPath('correct', true)->assertJsonPath('question.answer', $q->answer);
    }

    public function test_part_practice_can_be_limited_to_one_test(): void
    {
        $test = Test::factory()->create();
        $inTest = Question::factory(3)->create(['part' => 5]);
        $test->questions()->attach($inTest->pluck('id')->mapWithKeys(fn ($id, $i) => [$id => ['position' => $i + 1]]));
        Question::factory(4)->create(['part' => 5]); // câu ngoài đề

        $ids = $this->getJson("/api/practice/part/5?test={$test->slug}")->assertOk()->json('data.*.id');
        $this->assertEqualsCanonicalizing($inTest->pluck('id')->all(), $ids);

        $this->getJson('/api/practice/part/5?test=khong-co')->assertUnprocessable();
    }

    public function test_question_bank_can_be_filtered(): void
    {
        Question::factory(3)->create(['category' => 'Đại từ']);
        Question::factory(2)->create(['category' => 'Từ loại']);

        $this->getJson('/api/questions?category=Đại từ')->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_tests_list_only_shows_published(): void
    {
        Test::factory()->withQuestions(2)->create();
        Test::factory()->create(['is_published' => false]);

        $this->getJson('/api/tests')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.questions_count', 2)
            ->assertJsonStructure(['data' => [['parts']]]);
    }

    public function test_test_detail_counts_questions_per_part(): void
    {
        $test = Test::factory()->withQuestions(3)->create();

        $this->getJson("/api/tests/{$test->slug}")->assertOk()
            ->assertJsonPath('data.questions_count', 3)
            ->assertJsonPath('data.parts.5', 3);
    }

    public function test_word_progress_is_saved_per_user(): void
    {
        $topic = Topic::create(['slug' => 'finance', 'name' => 'Tài chính']);
        $word = $topic->words()->create(['word' => 'budget', 'meaning' => 'ngân sách']);
        Sanctum::actingAs(User::factory()->create());

        $this->putJson("/api/words/{$word->id}/progress", ['status' => 'known'])->assertOk();

        $this->getJson('/api/topics/finance/words')->assertOk()->assertJsonPath('data.0.status', 'known');
        $this->getJson('/api/topics')->assertOk()->assertJsonPath('data.0.known_count', 1);
        $this->getJson('/api/me/stats')->assertOk()->assertJsonPath('words_known', 1);
    }

    public function test_admin_routes_require_admin_role(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/admin/questions')->assertForbidden();
    }

    public function test_admin_can_create_question_and_test(): void
    {
        $admin = User::factory()->create();
        $admin->role = 'admin';
        $admin->save();
        Sanctum::actingAs($admin);

        $qid = $this->postJson('/api/admin/questions', [
            'part' => 5, 'stem' => 'She ____ here.', 'answer' => 'A',
            'choices' => [['label' => 'A', 'text' => 'works'], ['label' => 'B', 'text' => 'work'],
                ['label' => 'C', 'text' => 'working'], ['label' => 'D', 'text' => 'to work']],
        ])->assertCreated()->json('data.id');

        $this->postJson('/api/admin/tests', [
            'slug' => 'de-moi', 'title' => 'Đề mới', 'duration_minutes' => 10, 'question_ids' => [$qid],
        ])->assertCreated()->assertJsonPath('data.questions_count', 1);
    }
}
