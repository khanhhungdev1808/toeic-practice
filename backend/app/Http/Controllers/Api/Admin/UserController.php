<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\LockUserRequest;
use App\Http\Resources\AdminUserResource;
use App\Models\User;
use App\Services\AdminReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Quản lý người học: xem tiến độ, khóa / mở, đặt lại mật khẩu */
class UserController extends Controller
{
    public function index(Request $request)
    {
        return AdminUserResource::collection(User::withCount('attempts')
            ->when($request->search, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%")))
            ->latest('id')
            ->paginate(20));
    }

    public function show(User $user, AdminReportService $report): JsonResponse
    {
        return response()->json(['data' => (new AdminUserResource($user))->resolve() + ['progress' => $report->progress($user)]]);
    }

    public function lock(LockUserRequest $request, User $user): AdminUserResource
    {
        $this->forbidAdminTarget($user);

        $user->forceFill(['locked_at' => $request->boolean('locked') ? now() : null])->save();
        if ($user->locked_at) {
            $user->tokens()->delete(); // đăng xuất ngay mọi thiết bị
        }

        return new AdminUserResource($user);
    }

    /** Sinh mật khẩu tạm, chỉ trả về đúng một lần để admin đưa cho người học */
    public function resetPassword(User $user): JsonResponse
    {
        $this->forbidAdminTarget($user);

        $password = Str::password(12, symbols: false);
        $user->update(['password' => $password]);
        $user->tokens()->delete();

        return response()->json(['password' => $password]);
    }

    /** Admin không khóa hay đổi mật khẩu admin (kể cả chính mình), tránh tự khóa ngoài hệ thống */
    private function forbidAdminTarget(User $user): void
    {
        abort_if($user->isAdmin(), 403, 'Không thể thao tác trên tài khoản quản trị.');
    }
}
