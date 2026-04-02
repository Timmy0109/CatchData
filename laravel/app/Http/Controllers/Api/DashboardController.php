<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __construct(private DashboardService $service) {}

    /** GET /api/v1/dashboard/stats — 首頁統計卡片 */
    public function stats(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => $this->service->overviewStats(),
        ]);
    }

    /** GET /api/v1/dashboard/crawler-calendar — 14 天爬蟲日曆格狀態 */
    public function crawlerCalendar(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => $this->service->crawlerDailySummary(14),
        ]);
    }

    /** GET /api/v1/dashboard/token-trend — Token 消耗折線圖 */
    public function tokenTrend(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => $this->service->tokenUsageTrend(30),
        ]);
    }

    /** GET /api/v1/dashboard/logs — 爬蟲執行 Log 列表 */
    public function logs(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => $this->service->recentLogs(50),
        ]);
    }
}
