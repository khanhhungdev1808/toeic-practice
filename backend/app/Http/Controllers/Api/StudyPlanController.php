<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateStudyPlanRequest;
use App\Models\StudyPlan;
use App\Services\StudyPlanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Lộ trình học của người đang đăng nhập (mỗi người một lộ trình, nên không cần id trên URL) */
class StudyPlanController extends Controller
{
    public function __construct(private StudyPlanService $plans) {}

    public function show(Request $request): JsonResponse
    {
        return $this->respond($this->plans->planFor($request->user()));
    }

    public function update(UpdateStudyPlanRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();
        // Mục tiêu, số phút, ngày thi là thông tin chung của tài khoản (trang Hôm nay, Tiến độ cũng đọc)
        $user->update(['target_score' => $data['target_score'], 'daily_minutes' => $data['daily_minutes'], 'exam_date' => $data['exam_date'] ?? null]);
        $plan = $this->plans->planFor($user);
        $plan->update(['current_score' => $data['current_score'] ?? null, 'days_per_week' => $data['days_per_week'], 'priority_parts' => $data['priority_parts']]);
        $this->plans->reschedule($plan);

        return $this->respond($plan);
    }

    /** Làm lại lộ trình từ đầu, tính ngày 1 là hôm nay */
    public function reset(Request $request): JsonResponse
    {
        $plan = $this->plans->planFor($request->user());
        $plan->days()->delete();
        $plan->update(['start_date' => today()]);

        return $this->respond($plan);
    }

    private function respond(StudyPlan $plan): JsonResponse
    {
        $plan->refresh()->load('user');

        return response()->json(['data' => [
            'settings' => [
                'start_date' => $plan->start_date->toDateString(),
                'current_score' => $plan->current_score,
                'target_score' => $plan->user->target_score ?? 650,
                'daily_minutes' => $plan->user->daily_minutes ?? 30,
                'exam_date' => $plan->user->exam_date?->toDateString(),
                'days_per_week' => $plan->days_per_week,
                'priority_parts' => $plan->priority_parts ?? [],
            ],
        ] + $this->plans->build($plan)]);
    }
}
