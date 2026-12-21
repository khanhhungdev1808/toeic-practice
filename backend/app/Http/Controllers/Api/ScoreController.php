<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ScoreService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API công khai cho bảng "Lộ trình" ở trang chủ: điểm mục tiêu cần đúng bao nhiêu câu.
 * Đặt ở backend để frontend và phần chấm bài dùng CHUNG một bảng quy đổi (ScoreService),
 * tránh hai nơi tính lệch nhau.
 */
class ScoreController extends Controller
{
    public function target(Request $request, ScoreService $scores): JsonResponse
    {
        $data = $request->validate(['score' => ['required', 'integer', 'between:10,990']]);

        return response()->json(['data' => $scores->target((int) $data['score'])]);
    }
}
