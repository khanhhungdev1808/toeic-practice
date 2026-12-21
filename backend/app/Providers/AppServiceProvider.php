<?php

namespace App\Providers;

use App\Contracts\WritingGrader;
use App\Services\ClaudeWritingGrader;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Bộ chấm bài Viết: mặc định dùng Claude; test thay bằng bản giả qua $this->app->instance(...)
        $this->app->bind(WritingGrader::class, fn () => new ClaudeWritingGrader(
            config('services.anthropic.key'),
            config('services.anthropic.model'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
