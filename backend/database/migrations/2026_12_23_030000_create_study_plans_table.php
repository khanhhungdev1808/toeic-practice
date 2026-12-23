<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Phần cấu hình riêng của lộ trình; điểm mục tiêu, số phút và ngày thi vẫn nằm ở bảng users
        Schema::create('study_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->date('start_date');
            $table->unsignedSmallInteger('current_score')->nullable(); // điểm người học tự nhập
            $table->unsignedTinyInteger('days_per_week')->default(7);
            $table->json('priority_parts')->nullable();
            $table->timestamps();
        });

        // Nhiệm vụ của một ngày được "chốt" khi ngày đó tới, để không đổi giữa chừng theo kết quả mới làm
        Schema::create('study_plan_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('study_plan_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->json('tasks');
            $table->unique(['study_plan_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('study_plan_days');
        Schema::dropIfExists('study_plans');
    }
};
