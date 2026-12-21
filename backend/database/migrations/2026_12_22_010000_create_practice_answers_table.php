<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lưu từng câu làm ở phần Luyện tập (chấm qua /practice/check) để trang Tiến độ tính cả luyện tập,
 * giống trang gốc: số câu đã làm, tỉ lệ đúng theo dạng, ngày có học, và điểm dự đoán khi chưa có đề full.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('practice_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->char('selected', 1);
            $table->boolean('is_correct');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('practice_answers');
    }
};
