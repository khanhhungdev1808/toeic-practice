<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nhóm câu dùng chung một đoạn: hội thoại (Part 3), bài nói (Part 4),
        // đoạn văn điền từ (Part 6), bài đọc hiểu (Part 7).
        Schema::create('question_groups', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();               // ví dụ: ets-test1-g32
            $table->unsignedTinyInteger('part');
            $table->text('passage')->nullable();            // đoạn văn (Part 6, 7). Nhiều đoạn: ngăn bởi dòng "---"
            $table->text('transcript')->nullable();         // lời thoại (Part 3, 4): chỉ hiện khi xem lại
            $table->text('translation')->nullable();
            $table->string('audio_path')->nullable();
            $table->string('image_path')->nullable();       // biểu đồ, bảng (Part 3, 4, 7)
            $table->timestamps();
        });

        Schema::table('questions', function (Blueprint $table) {
            $table->foreignId('question_group_id')->nullable()->after('id')
                ->constrained()->nullOnDelete();
            // Lời thoại của câu lẻ Part 1, 2: chỉ hiện khi xem lại, không hiện lúc làm bài
            $table->text('transcript')->nullable()->after('passage');
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('question_group_id');
            $table->dropColumn('transcript');
        });
        Schema::dropIfExists('question_groups');
    }
};
