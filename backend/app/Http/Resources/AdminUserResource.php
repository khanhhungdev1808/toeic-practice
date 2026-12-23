<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/** Người dùng trong khu quản trị: thêm trạng thái khóa (không bao giờ có mật khẩu) */
class AdminUserResource extends UserResource
{
    public function toArray(Request $request): array
    {
        return parent::toArray($request) + [
            'locked_at' => $this->locked_at,
            'attempts_count' => $this->whenCounted('attempts'),
        ];
    }
}
