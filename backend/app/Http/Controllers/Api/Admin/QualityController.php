<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\QuestionReport;
use App\Services\QuestionQualityService;
use Illuminate\Http\JsonResponse;

class QualityController extends Controller
{
    public function index(QuestionQualityService $quality): JsonResponse
    {
        return response()->json(['data' => [
            'reports' => $quality->openReports(),
            'suspicious' => $quality->suspicious(),
        ]]);
    }

    public function resolve(QuestionReport $report): JsonResponse
    {
        $report->update(['resolved_at' => now()]);

        return response()->json(null, 204);
    }
}
