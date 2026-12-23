<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attempts', function (Blueprint $table) {
            // full: cả đề | lc: riêng Nghe | rc: riêng Đọc | mini: 25 câu rút từ đề
            $table->string('section', 8)->default('full')->after('test_id');
        });
    }

    public function down(): void
    {
        Schema::table('attempts', fn (Blueprint $table) => $table->dropColumn('section'));
    }
};
