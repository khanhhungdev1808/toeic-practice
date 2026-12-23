<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Tạo tài khoản quản trị, hoặc đặt lại mật khẩu cho admin đã có.
 * Dùng trên server thật, nơi seeder không tạo tài khoản mẫu. Mật khẩu gõ ẩn, không nằm trong lịch sử lệnh.
 */
class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin {email}';

    protected $description = 'Tạo hoặc đặt lại mật khẩu tài khoản quản trị';

    public function handle(): int
    {
        $email = $this->argument('email');
        $password = (string) $this->secret('Mật khẩu (ít nhất 12 ký tự)');

        $check = Validator::make(compact('email', 'password'), ['email' => 'required|email', 'password' => 'required|min:12']);
        if ($check->fails()) {
            $this->error($check->errors()->first());

            return self::FAILURE;
        }

        $user = User::firstOrNew(['email' => $email]);
        if ($user->exists && ! $user->isAdmin()) {
            $this->error('Email này đang là tài khoản học viên. Hãy dùng email khác.');

            return self::FAILURE;
        }

        $user->forceFill(['name' => $user->name ?: 'Admin', 'password' => $password, 'role' => 'admin'])->save();
        $user->tokens()->delete();
        $this->info("Đã lưu tài khoản quản trị {$email}.");

        return self::SUCCESS;
    }
}
