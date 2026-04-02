<?php

namespace App\Services;

use App\Models\CrawlerLog;
use App\Models\Product;
use App\Models\ProductPrice;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * 取得最近 14 天爬蟲暫存表狀態（監控面板用）
     */
    public function crawlerDailySummary(int $days = 14): array
    {
        $rows = CrawlerLog::dailySummary($days);

        // 建立日期 → 彙總資料 Map（前端日曆格狀顯示用）
        $map = [];
        foreach ($rows as $row) {
            $date = $row->run_date->toDateString();
            $map[$date] = [
                'date'          => $date,
                'raw_table'     => $row->raw_table,
                'keyword_count' => (int) $row->keyword_count,
                'total_rows'    => (int) $row->total_rows,
                'token_used'    => (int) $row->token_used,
                'status'        => (int) $row->worst_status,
                'status_label'  => match ((int) $row->worst_status) {
                    0 => '執行中', 1 => '成功', 2 => '失敗', default => '-',
                },
            ];
        }

        // 填滿 14 天（無記錄的日期顯示為「未執行」）
        $result = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $result[] = $map[$date] ?? [
                'date'          => $date,
                'raw_table'     => null,
                'keyword_count' => 0,
                'total_rows'    => 0,
                'token_used'    => 0,
                'status'        => -1,
                'status_label'  => '未執行',
            ];
        }

        return $result;
    }

    /**
     * 近 30 天 Token 消耗量（折線圖用）
     */
    public function tokenUsageTrend(int $days = 30): array
    {
        return CrawlerLog::selectRaw("run_date, SUM(token_used) AS token_used")
            ->where('run_date', '>=', now()->subDays($days)->toDateString())
            ->groupBy('run_date')
            ->orderBy('run_date')
            ->get()
            ->map(fn($r) => [
                'date'       => $r->run_date,
                'token_used' => (int) $r->token_used,
            ])
            ->toArray();
    }

    /**
     * 首頁統計卡片數值
     */
    public function overviewStats(): array
    {
        return [
            'total_products'   => Product::active()->count(),
            'total_prices'     => ProductPrice::upcoming()->count(),
            'today_scraped'    => CrawlerLog::where('run_date', now()->toDateString())
                                    ->sum('total_rows'),
            'today_token_used' => CrawlerLog::where('run_date', now()->toDateString())
                                    ->sum('token_used'),
        ];
    }

    /**
     * 最近爬蟲記錄（逐筆，管理後台 Log 列表用）
     */
    public function recentLogs(int $limit = 50): \Illuminate\Support\Collection
    {
        return CrawlerLog::orderByDesc('created_at')
            ->limit($limit)
            ->get()
            ->map(fn($log) => [
                'id'            => $log->id,
                'run_date'      => $log->run_date->toDateString(),
                'raw_table'     => $log->raw_table,
                'keyword'       => $log->keyword,
                'status'        => $log->status,
                'status_label'  => $log->status_label,
                'total_rows'    => $log->total_rows,
                'token_used'    => $log->token_used,
                'error_code'    => $log->error_code,
                'error_message' => $log->error_message,
                'created_at'    => $log->created_at->toDateTimeString(),
            ]);
    }
}
