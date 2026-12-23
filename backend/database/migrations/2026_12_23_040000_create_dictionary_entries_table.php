<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Từ điển Anh–Việt dùng để tra khi nhấp đúp; nạp bằng `php artisan dictionary:import`
        Schema::create('dictionary_entries', function (Blueprint $table) {
            $table->id();
            $table->string('word', 100)->unique();
            $table->string('ipa', 150)->nullable();
            $table->json('senses'); // [{pos, meanings[], example}]
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dictionary_entries');
    }
};
