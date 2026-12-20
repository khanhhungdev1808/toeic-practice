<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Chủ đề từ vựng: Tài chính, Nhân sự, ...
        Schema::create('topics', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('name_en')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('words', function (Blueprint $table) {
            $table->id();
            $table->foreignId('topic_id')->constrained()->cascadeOnDelete();
            $table->string('word');
            $table->string('ipa')->nullable();
            $table->string('pos', 50)->nullable();       // từ loại: noun, verb...
            $table->text('meaning');
            $table->unsignedSmallInteger('band')->nullable(); // mức điểm: 450, 650...
            $table->text('example')->nullable();
            $table->timestamps();
            $table->index(['topic_id', 'band']);
        });

        // Tiến độ học flashcard của từng người dùng với từng từ
        Schema::create('user_words', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('word_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('learning'); // learning | known
            $table->unsignedInteger('review_count')->default(0);
            $table->timestamp('last_reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'word_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_words');
        Schema::dropIfExists('words');
        Schema::dropIfExists('topics');
    }
};
