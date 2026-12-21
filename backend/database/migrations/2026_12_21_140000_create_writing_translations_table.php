<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Câu dịch Việt → Anh khởi động trước khi viết email/luận (A2, B1, B2) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('writing_translations', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('level', 4); // A2 | B1 | B2
            $table->string('topic');
            $table->text('vi');
            $table->json('keywords');
            $table->text('model_en'); // câu mẫu: chỉ trả về sau khi người học nộp câu dịch
            $table->text('tip_vi')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['level', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('writing_translations');
    }
};
