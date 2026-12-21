<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ôn từ vựng theo hộp Leitner (giống trang gốc, API /api/leitner):
 * mỗi từ nằm ở một hộp 1-5, nhớ thì lên hộp, quên thì về hộp 1;
 * hộp càng cao thì càng lâu mới phải ôn lại (next_review_at).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_words', function (Blueprint $table) {
            $table->unsignedTinyInteger('box')->default(1)->after('status');
            $table->timestamp('next_review_at')->nullable()->after('last_reviewed_at');
            $table->index(['user_id', 'next_review_at']);
        });

        // Dữ liệu cũ: "đã thuộc" vào hộp 5, "đang học" ở hộp 1 và ôn lại ngày hôm sau lần học cuối
        DB::table('user_words')->where('status', 'known')->update(['box' => 5]);
        foreach (DB::table('user_words')->get(['id', 'status', 'last_reviewed_at']) as $row) {
            $base = $row->last_reviewed_at ? \Illuminate\Support\Carbon::parse($row->last_reviewed_at) : now();
            DB::table('user_words')->where('id', $row->id)->update([
                'next_review_at' => $base->copy()->addDays($row->status === 'known' ? 15 : 1),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('user_words', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'next_review_at']);
            $table->dropColumn(['box', 'next_review_at']);
        });
    }
};
