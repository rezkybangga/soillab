<?php

namespace App\Http\Controllers;

use App\Services\SystemMetricsService;
use Illuminate\Http\JsonResponse;

class SystemMetricsController extends Controller
{
    public function __invoke(SystemMetricsService $service): JsonResponse
    {
        return response()->json($service->getMetrics());
    }
}
