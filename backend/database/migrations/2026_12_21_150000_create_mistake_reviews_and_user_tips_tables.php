<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * - mistake_reviews: câu sai được ôn theo hộp Leitner (giống "mistakes" của trang gốc:
 *   box, wrongCount, nextReviewDate, isMastered).
 * - user_tips: mẹo đã lưu và kết quả "Kiểm tra 10s", trước đây chỉ nằm trong localStorage.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mistake_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('box')->default(1);
            $table->unsignedInteger('wrong_count')->default(1);
            $table->timestamp('last_wrong_at')->nullable();
            $table->timestamp('last_reviewed_at')->nullable();
            $table->timestamp('next_review_at')->nullable();
            $table->timestamp('mastered_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'question_id']);
            $table->index(['user_id', 'mastered_at', 'next_review_at']);
        });

        Schema::create('user_tips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete(); // mẹo gắn với câu hỏi
            $table->boolean('saved')->default(false);
            $table->string('result', 16)->nullable(); // verified | needs_review
            $table->timestamps();
            $table->unique(['user_id', 'question_id']);
        });

        // Chuyển dữ liệu cũ: câu nào lần trả lời gần nhất còn sai thì đưa vào hộp 1, đến hạn ôn ngay
        $latest = DB::table('attempt_answers')
            ->join('attempts', 'attempts.id', '=', 'attempt_answers.attempt_id')
            ->groupBy('attempts.user_id', 'attempt_answers.question_id')
            ->selectRaw('max(attempt_answers.id) as id');
        $rows = DB::table('attempt_answers')
            ->joinSub($latest, 'latest', 'latest.id', '=', 'attempt_answers.id')
            ->join('attempts', 'attempts.id', '=', 'attempt_answers.attempt_id')
            ->where('attempt_answers.is_correct', false)
            ->whereNotNull('attempt_answers.selected')
            ->get(['attempts.user_id', 'attempt_answers.question_id', 'attempts.submitted_at']);
        foreach ($rows->chunk(500) as $chunk) {
            DB::table('mistake_reviews')->insertOrIgnore($chunk->map(fn ($r) => [
                'user_id' => $r->user_id, 'question_id' => $r->question_id, 'box' => 1, 'wrong_count' => 1,
                'last_wrong_at' => $r->submitted_at, 'next_review_at' => $r->submitted_at ?? now(),
                'created_at' => now(), 'updated_at' => now(),
            ])->all());
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_tips');
        Schema::dropIfExists('mistake_reviews');
    }
};
