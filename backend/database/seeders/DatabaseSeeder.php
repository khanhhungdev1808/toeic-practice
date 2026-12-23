<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\TestImporter;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Tài khoản mẫu mật khẩu ai cũng biết: chỉ tạo ở máy dev.
        // Trên server thật dùng: php artisan app:create-admin <email>
        if (! app()->isProduction()) {
            User::updateOrCreate(['email' => 'admin@example.com'], [
                'name' => 'Admin', 'password' => 'password', 'role' => 'admin',
            ]);
            User::updateOrCreate(['email' => 'student@example.com'], [
                'name' => 'Học viên', 'password' => 'password', 'role' => 'user',
            ]);
        }

        $this->call([
            VocabularySeeder::class,
            QuestionSeeder::class,
            TestSeeder::class,
        ]);

        // Đề mẫu đủ 7 Part, nhập bằng cùng công cụ với lệnh: php artisan toeic:import
        (new TestImporter(database_path('data/example-test')))->import();
    }
}
