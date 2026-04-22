<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ScraperTrigger;
use Illuminate\Http\JsonResponse;

class ScraperController extends Controller
{
    /** POST /api/v1/scraper/trigger — 手動觸發爬蟲 */
    public function trigger(): JsonResponse
    {
        $busy = ScraperTrigger::whereIn('status', ['pending', 'running'])->first();
        if ($busy) {
            return response()->json([
                'success' => false,
                'message' => '爬蟲已在執行或排隊中，請稍後再試',
                'data'    => $this->format($busy),
            ], 409);
        }

        $trigger = ScraperTrigger::create(['status' => 'pending', 'triggered_by' => 'web']);

        return response()->json([
            'success' => true,
            'data'    => $this->format($trigger),
        ], 201);
    }

    /** GET /api/v1/scraper/status — 查詢最新觸發狀態 */
    public function status(): JsonResponse
    {
        $latest = ScraperTrigger::orderByDesc('created_at')->first();

        return response()->json([
            'success' => true,
            'data'    => $latest ? $this->format($latest) : null,
        ]);
    }

    private function format(ScraperTrigger $t): array
    {
        return [
            'id'            => $t->id,
            'status'        => $t->status,
            'triggered_by'  => $t->triggered_by,
            'started_at'    => $t->started_at?->toIso8601String(),
            'finished_at'   => $t->finished_at?->toIso8601String(),
            'error_message' => $t->error_message,
            'total_rows'    => $t->total_rows,
            'created_at'    => $t->created_at->toIso8601String(),
        ];
    }
}
