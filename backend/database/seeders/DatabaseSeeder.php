<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Tài khoản mẫu để đăng nhập thử (chỉ dùng ở máy local)
        User::updateOrCreate(['email' => 'admin@example.com'], [
            'name' => 'Admin', 'password' => 'password', 'role' => 'admin',
        ]);
        User::updateOrCreate(['email' => 'student@example.com'], [
            'name' => 'Học viên', 'password' => 'password', 'role' => 'user',
        ]);

        $this->call([
            VocabularySeeder::class,
            QuestionSeeder::class,
            TestSeeder::class,
        ]);
    }
}
