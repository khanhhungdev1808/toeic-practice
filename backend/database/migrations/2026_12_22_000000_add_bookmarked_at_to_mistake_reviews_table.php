<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nút "Đánh dấu để ôn lại sau" trên màn luyện: câu được đánh dấu vào Sổ tay giống câu làm sai,
 * dùng chung bảng mistake_reviews (cùng cách ôn theo hộp Leitner) thay vì tạo bảng mới.
 * bookmarked_at khác null = người học tự đánh dấu; wrong_count = 0 nếu chưa từng làm sai.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mistake_reviews', function (Blueprint $table) {
            $table->timestamp('bookmarked_at')->nullable()->after('mastered_at');
        });
    }

    public function down(): void
    {
        Schema::table('mistake_reviews', function (Blueprint $table) {
            $table->dropColumn('bookmarked_at');
        });
    }
};
