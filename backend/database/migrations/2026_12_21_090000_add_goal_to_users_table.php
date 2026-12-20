<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Mục tiêu học của từng người: dùng cho trang "Hôm nay" và "Tài khoản"
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedSmallInteger('target_score')->nullable()->after('role'); // 450, 650, 800...
            $table->unsignedSmallInteger('daily_minutes')->default(30)->after('target_score');
            $table->date('exam_date')->nullable()->after('daily_minutes');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['target_score', 'daily_minutes', 'exam_date']);
        });
    }
};
