<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DictionaryTest extends TestCase
{
    use RefreshDatabase;

    private function import(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'dict');
        file_put_contents($file, "@study /'stʌdi/\n*  danh từ\n- sự học tập\n=to study+ học\n!brown study\n- đang trầm tư\n*  động từ\n- học, nghiên cứu\n\n@stop /stɔp/\n*  động từ\n- dừng lại\n");
        $this->artisan('dictionary:import', ['file' => $file])->assertSuccessful();
        unlink($file);
    }

    public function test_lookup_finds_the_base_form_and_skips_idioms(): void
    {
        $this->import();

        $this->getJson('/api/dictionary?word=Studies')->assertOk()
            ->assertJsonPath('data.word', 'study')
            ->assertJsonPath('data.senses.0.meanings', ['sự học tập'])
            ->assertJsonPath('data.senses.1.pos', 'động từ');
        $this->getJson('/api/dictionary?word=stopped')->assertJsonPath('data.word', 'stop');
        $this->getJson('/api/dictionary?word=zzzz')->assertJsonPath('data.senses', [])->assertJsonPath('data.ready', true);
        $this->getJson('/api/dictionary?word=123')->assertUnprocessable();
    }

    public function test_only_logged_in_users_can_save_and_saving_is_not_a_review(): void
    {
        $this->import();
        $this->postJson('/api/dictionary/save', ['word' => 'study'])->assertUnauthorized();

        Sanctum::actingAs($user = User::factory()->create());
        $this->postJson('/api/dictionary/save', ['word' => 'studies'])->assertOk()->assertJsonPath('data.word', 'study');
        $this->postJson('/api/dictionary/save', ['word' => 'study'])->assertOk();

        $this->assertDatabaseCount('words', 1);
        $this->assertNull($user->words()->first()->pivot->last_reviewed_at);
        $this->postJson('/api/dictionary/save', ['word' => 'zzzz'])->assertNotFound();
    }
}
