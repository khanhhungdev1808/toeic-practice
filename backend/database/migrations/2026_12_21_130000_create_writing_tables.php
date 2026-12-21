<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Luyện Viết (TOEIC Writing): đề viết câu theo tranh, trả lời email, bài luận,
 * và bài làm của người học (kèm kết quả kiểm tra tự động và điểm AI chấm).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('writing_tasks', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();              // vd. sentence-1, email-01, essay-01
            $table->string('type', 20);                     // sentence | email | essay
            $table->string('title');
            $table->string('level', 30)->nullable();       // Cơ bản / Chuẩn thi / Nâng cao
            $table->text('focus')->nullable();             // trọng tâm ngữ pháp của bộ
            $table->json('content');                       // đề: tranh + từ cho sẵn / email / câu hỏi luận
            $table->json('sample')->nullable();            // bài mẫu, mẹo: CHỈ trả về sau khi nộp
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['type', 'sort_order']);
        });

        Schema::create('writing_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('writing_task_id')->constrained()->cascadeOnDelete();
            $table->json('answers');                       // sentence: 5 câu; email/essay: 1 đoạn
            $table->unsignedInteger('word_count')->default(0);
            $table->json('checks');                        // kết quả kiểm tra tự động
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->unsignedSmallInteger('ai_score')->nullable();
            $table->unsignedSmallInteger('ai_max')->nullable();
            $table->json('ai_feedback')->nullable();
            $table->timestamp('graded_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('writing_submissions');
        Schema::dropIfExists('writing_tasks');
    }
};
