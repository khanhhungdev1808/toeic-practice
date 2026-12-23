<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminReportService;
use Illuminate\Http\JsonResponse;

class OverviewController extends Controller
{
    public function __invoke(AdminReportService $report): JsonResponse
    {
        return response()->json(['data' => $report->overview()]);
    }
}
