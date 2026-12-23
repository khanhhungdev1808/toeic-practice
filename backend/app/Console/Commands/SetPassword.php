<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Đặt mật khẩu tự chọn cho một tài khoản có sẵn. Mật khẩu gõ ẩn, không nằm trong lịch sử lệnh.
 * Admin phải dài hơn học viên vì tài khoản này sửa và xóa được dữ liệu.
 */
class SetPassword extends Command
{
    protected $signature = 'app:set-password {email}';

    protected $description = 'Đổi mật khẩu một tài khoản';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();
        if (! $user) {
            $this->error('Không có tài khoản với email này.');

            return self::FAILURE;
        }

        $min = $user->isAdmin() ? 12 : 8;
        $password = (string) $this->secret("Mật khẩu mới (ít nhất {$min} ký tự)");
        $check = Validator::make(compact('password'), ['password' => "required|min:{$min}"]);
        if ($check->fails() || $password !== (string) $this->secret('Nhập lại mật khẩu')) {
            $this->error($check->fails() ? $check->errors()->first() : 'Hai lần nhập không giống nhau.');

            return self::FAILURE;
        }

        $user->forceFill(['password' => $password])->save();
        $user->tokens()->delete();
        $this->info("Đã đổi mật khẩu {$user->email}.");

        return self::SUCCESS;
    }
}
