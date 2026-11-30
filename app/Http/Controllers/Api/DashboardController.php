<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboardService)
    {
    }

    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'range' => ['sometimes', 'string', 'in:24h,7d'],
        ]);

        $range = $validated['range'] ?? '24h';

        return response()->json(
            $this->dashboardService->getSummary($request->user(), $range)
        );
    }
}
