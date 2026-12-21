<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreActualScoreRequest;
use App\Models\ActualScore;
use App\Models\User;
use App\Services\PredictionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Điểm thi thật + đối chiếu với dự đoán của app (bài thi thử Full gần nhất trước ngày thi) */
class ActualScoreController extends Controller
{
    /** Cần ít nhất ngần này người có cặp (thật, dự đoán) mới công bố độ chính xác chung, giống trang gốc */
    public const MIN_SAMPLE = 20;

    public function index(Request $request): JsonResponse
    {
        $rows = ActualScore::where('user_id', $request->user()->id)->orderByDesc('exam_date')->get();

        return response()->json([
            'data' => $rows->map(fn ($s) => $this->present($s)),
            'accuracy' => $this->accuracy(),
        ]);
    }

    /** GET /score/accuracy (công khai): độ lệch dự đoán chung, hiện ở phòng chờ thi */
    public function publicAccuracy(): JsonResponse
    {
        return response()->json($this->accuracy());
    }

    /** POST: cùng ngày thi thì sửa điểm, giữ nguyên dự đoán đã chụp lần đầu */
    public function store(StoreActualScoreRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();
        // whereDate: cột date có thể được lưu kèm giờ (00:00:00) nên so chuỗi trực tiếp sẽ không khớp
        $score = ActualScore::where('user_id', $user->id)->whereDate('exam_date', $data['exam_date'])->first()
            ?? new ActualScore(['user_id' => $user->id]);
        $isNew = ! $score->exists;
        if ($isNew) {
            $score->predicted_score = $this->predictedBefore($user, $data['exam_date']);
        }
        $score->fill($data)->save();

        return response()->json(['data' => $this->present($score)], $isNew ? 201 : 200);
    }

    public function destroy(Request $request, ActualScore $actualScore): JsonResponse
    {
        abort_unless($actualScore->user_id === $request->user()->id, 404);
        $actualScore->delete();

        return response()->json(null, 204);
    }

    /**
     * Dự đoán = tổng điểm lượt thi full HỢP LỆ gần nhất nộp trước hết ngày thi
     * (cùng quy tắc với điểm dự đoán ở trang Tiến độ, xem PredictionService).
     */
    private function predictedBefore(User $user, string $date): ?int
    {
        return app(PredictionService::class)
            ->latestValidFullAttempt($user, now()->parse($date)->endOfDay()->toDateTimeString())?->total_score;
    }

    private function present(ActualScore $s): array
    {
        return [
            'id' => $s->id,
            'exam_date' => $s->exam_date->toDateString(),
            'total_score' => $s->total_score,
            'listening_score' => $s->listening_score,
            'reading_score' => $s->reading_score,
            'predicted_score' => $s->predicted_score,
            'difference' => $s->difference(),
        ];
    }

    /** Độ lệch trung bình (tuyệt đối) giữa điểm thật và dự đoán, mỗi người lấy lần thi gần nhất */
    private function accuracy(): array
    {
        $latest = ActualScore::whereNotNull('predicted_score')->orderByDesc('exam_date')->get()->unique('user_id');
        $n = $latest->count();

        return [
            'sample' => $n,
            'min_sample' => self::MIN_SAMPLE,
            'mean_abs_error' => $n >= self::MIN_SAMPLE ? (int) round($latest->avg(fn ($s) => abs($s->difference()))) : null,
        ];
    }
}
