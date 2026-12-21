<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Số câu đã trả lời (không tính bỏ trống) của lượt thi. Lưu lúc nộp để lọc nhanh lượt "hợp lệ"
 * (làm từ 80% số câu) cho điểm dự đoán, khỏi phải đếm lại attempt_answers mỗi lần.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attempts', function (Blueprint $table) {
            $table->unsignedSmallInteger('answered_count')->nullable()->after('correct_count');
        });

        // Điền cho các lượt đã nộp trước đây
        DB::table('attempts')->whereNotNull('submitted_at')->update([
            'answered_count' => DB::raw('(select count(*) from attempt_answers where attempt_answers.attempt_id = attempts.id and attempt_answers.selected is not null)'),
        ]);
    }

    public function down(): void
    {
        Schema::table('attempts', function (Blueprint $table) {
            $table->dropColumn('answered_count');
        });
    }
};
