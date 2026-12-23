<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Tạo 1 admin và 2 học viên cho bản demo. Mật khẩu sinh ngẫu nhiên, chỉ in ra một lần,
 * vì bản demo mở ra Internet nên không dùng được mật khẩu cố định ghi trong repo.
 * Chạy lại sẽ cấp mật khẩu mới.
 */
class DemoAccounts extends Command
{
    private const ACCOUNTS = [
        ['admin@demo.test', 'Admin demo', 'admin'],
        ['hocvien1@demo.test', 'Học viên 1', 'user'],
        ['hocvien2@demo.test', 'Học viên 2', 'user'],
    ];

    protected $signature = 'app:demo-accounts';

    protected $description = 'Tạo 1 admin và 2 học viên demo với mật khẩu ngẫu nhiên';

    public function handle(): int
    {
        $rows = [];
        foreach (self::ACCOUNTS as [$email, $name, $role]) {
            $password = Str::password(14, symbols: false);
            $user = User::firstOrNew(['email' => $email]);
            // forceFill vì role và locked_at không cho gán hàng loạt; mở khóa luôn nếu lần demo trước đã khóa
            $user->forceFill(['name' => $name, 'role' => $role, 'password' => $password, 'locked_at' => null])->save();
            $user->tokens()->delete();
            $rows[] = [$email, $password, $role === 'admin' ? 'Quản trị' : 'Học viên'];
        }

        $this->table(['Email', 'Mật khẩu', 'Quyền'], $rows);
        $this->warn('Hãy chép lại ngay, mật khẩu không xem lại được.');

        return self::SUCCESS;
    }
}
