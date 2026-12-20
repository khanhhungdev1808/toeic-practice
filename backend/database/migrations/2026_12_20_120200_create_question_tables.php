<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->string('code')->nullable()->unique();     // mã câu, ví dụ orig_p5_001
            $table->unsignedTinyInteger('part');              // Part 1..7
            $table->string('category')->nullable();           // dạng câu: Từ loại, Thì động từ...
            $table->unsignedSmallInteger('level')->nullable();// mục tiêu điểm: 450, 550, 750...
            $table->text('passage')->nullable();              // đoạn văn (Part 6, 7) hoặc transcript (Part 3, 4)
            $table->string('audio_path')->nullable();         // file nghe (Part 1-4)
            $table->string('image_path')->nullable();         // ảnh (Part 1, biểu đồ)
            $table->text('stem')->nullable();                 // nội dung câu hỏi
            $table->char('answer', 1);                        // đáp án đúng: A/B/C/D
            $table->text('translation')->nullable();
            $table->text('explanation')->nullable();
            $table->text('tip')->nullable();
            $table->text('vocabulary')->nullable();
            $table->timestamps();
            $table->index(['part', 'category']);
        });

        Schema::create('choices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->char('label', 1);   // A, B, C, D
            $table->text('text')->nullable(); // Part 1-2 có thể không có chữ (chỉ nghe)
            $table->unique(['question_id', 'label']);
        });

        Schema::create('tests', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('duration_minutes');
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        // Bảng trung gian: đề gồm những câu nào, theo thứ tự nào
        Schema::create('question_test', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->unique(['test_id', 'question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('question_test');
        Schema::dropIfExists('tests');
        Schema::dropIfExists('choices');
        Schema::dropIfExists('questions');
    }
};
