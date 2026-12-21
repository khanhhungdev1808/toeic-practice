<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Điểm thi TOEIC thật người học tự nhập (giống /api/actual-score của trang gốc).
 * predicted_score: điểm app dự đoán, chụp lại LÚC NHẬP LẦN ĐẦU từ bài thi thử gần nhất trước ngày thi.
 * Sửa điểm sau đó không đổi predicted_score, để so sánh không bị "chỉnh cho khớp".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('actual_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('exam_date');
            $table->unsignedSmallInteger('total_score');
            $table->unsignedSmallInteger('listening_score')->nullable();
            $table->unsignedSmallInteger('reading_score')->nullable();
            $table->unsignedSmallInteger('predicted_score')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'exam_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('actual_scores');
    }
};
