<?php

namespace Tests\Feature;

use App\Contracts\WritingGrader;
use App\Models\User;
use App\Models\WritingSubmission;
use App\Models\WritingTask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductionSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_can_be_turned_off(): void
    {
        config(['toeic.allow_registration' => false]);

        $this->postJson('/api/register', ['name' => 'A', 'email' => 'a@b.test', 'password' => 'password123', 'password_confirmation' => 'password123'])
            ->assertForbidden();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_the_api_is_rate_limited(): void
    {
        config(['toeic.api_rate_limit' => 2]);

        $this->getJson('/api/topics')->assertOk();
        $this->getJson('/api/topics')->assertOk();
        $this->getJson('/api/topics')->assertTooManyRequests();
    }

    public function test_ai_grading_has_a_daily_limit_even_for_the_same_submission(): void
    {
        config(['toeic.ai_daily_limit' => 1]);
        $this->app->instance(WritingGrader::class, new class implements WritingGrader
        {
            public function grade(WritingTask $task, array $answers): array
            {
                return ['score' => 1, 'max' => 5];
            }
        });
        $user = User::factory()->create();
        $submission = WritingSubmission::create([
            'user_id' => $user->id, 'writing_task_id' => WritingTask::factory()->create()->id,
            'answers' => ['x'], 'word_count' => 1, 'checks' => [], 'duration_seconds' => 1,
        ]);
        Sanctum::actingAs($user);

        $this->postJson("/api/writing/submissions/{$submission->id}/grade")->assertOk();
        $this->postJson("/api/writing/submissions/{$submission->id}/grade")->assertTooManyRequests();
    }

    public function test_create_admin_command_sets_a_strong_password_and_never_promotes_a_learner(): void
    {
        $this->artisan('app:create-admin boss@example.test')->expectsQuestion('Mật khẩu (ít nhất 12 ký tự)', 'short')->assertFailed();
        $this->artisan('app:create-admin boss@example.test')->expectsQuestion('Mật khẩu (ít nhất 12 ký tự)', 'a-long-password')->assertSuccessful();
        $this->assertTrue(User::where('email', 'boss@example.test')->first()->isAdmin());

        $learner = User::factory()->create();
        $this->artisan("app:create-admin {$learner->email}")->expectsQuestion('Mật khẩu (ít nhất 12 ký tự)', 'a-long-password')->assertFailed();
    }

    public function test_demo_accounts_command_creates_one_admin_and_two_learners(): void
    {
        $this->artisan('app:demo-accounts')->assertSuccessful();
        $this->artisan('app:demo-accounts')->assertSuccessful();

        $this->assertDatabaseCount('users', 3);
        $this->assertSame(1, User::where('role', 'admin')->count());
        $this->postJson('/api/login', ['email' => 'admin@demo.test', 'password' => 'password'])->assertUnprocessable();
    }

    public function test_set_password_command_changes_a_learner_password(): void
    {
        $user = User::factory()->create();
        $ask = 'Mật khẩu mới (ít nhất 8 ký tự)';

        $this->artisan("app:set-password {$user->email}")->expectsQuestion($ask, 'mot-mat-khau')->expectsQuestion('Nhập lại mật khẩu', 'khac-hoan-toan')->assertFailed();
        $this->artisan("app:set-password {$user->email}")->expectsQuestion($ask, 'mot-mat-khau')->expectsQuestion('Nhập lại mật khẩu', 'mot-mat-khau')->assertSuccessful();

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'mot-mat-khau'])->assertOk();
    }
}
