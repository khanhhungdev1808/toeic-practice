<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminUserTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): User
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin);

        return $admin;
    }

    public function test_students_cannot_manage_users(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $other = User::factory()->create();

        $this->getJson('/api/admin/overview')->assertForbidden();
        $this->getJson('/api/admin/users')->assertForbidden();
        $this->postJson("/api/admin/users/{$other->id}/reset-password")->assertForbidden();
        $this->putJson("/api/admin/users/{$other->id}/lock", ['locked' => true])->assertForbidden();
    }

    public function test_locked_user_is_signed_out_and_cannot_log_in_until_unlocked(): void
    {
        $student = User::factory()->create(['password' => 'password']);
        $student->createToken('web');
        $this->actingAsAdmin();

        $this->putJson("/api/admin/users/{$student->id}/lock", ['locked' => true])->assertOk();
        $this->assertSame(0, $student->tokens()->count());
        $this->postJson('/api/login', ['email' => $student->email, 'password' => 'password'])->assertUnprocessable();

        $this->putJson("/api/admin/users/{$student->id}/lock", ['locked' => false])->assertOk();
        $this->postJson('/api/login', ['email' => $student->email, 'password' => 'password'])->assertOk();
    }

    public function test_reset_password_returns_a_working_temporary_password(): void
    {
        $student = User::factory()->create(['password' => 'password']);
        $this->actingAsAdmin();

        $password = $this->postJson("/api/admin/users/{$student->id}/reset-password")->assertOk()->json('password');

        $this->postJson('/api/login', ['email' => $student->email, 'password' => 'password'])->assertUnprocessable();
        $this->postJson('/api/login', ['email' => $student->email, 'password' => $password])->assertOk();
    }

    public function test_admin_accounts_cannot_be_locked_or_reset(): void
    {
        $admin = $this->actingAsAdmin();

        $this->putJson("/api/admin/users/{$admin->id}/lock", ['locked' => true])->assertForbidden();
        $this->postJson("/api/admin/users/{$admin->id}/reset-password")->assertForbidden();
    }

    public function test_overview_and_user_detail_report_learners_only(): void
    {
        $student = User::factory()->create();
        $this->actingAsAdmin();

        $this->getJson('/api/admin/overview')->assertOk()->assertJsonPath('data.users.total', 1);
        $this->getJson("/api/admin/users/{$student->id}")->assertOk()
            ->assertJsonPath('data.progress.words_learned', 0)
            ->assertJsonMissingPath('data.password');
    }
}
