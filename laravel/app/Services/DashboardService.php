<?php

namespace App\Services;

use App\Enums\CrawlerStatus;
use App\Models\CrawlerLog;
use App\Models\Product;
use App\Models\ProductPrice;
use Illuminate\Database\Eloquent\Collection;

class DashboardService
{
    /**
     * 取得最近 N 天爬蟲暫存表執行狀態（監控面板日曆格用）。
     *
     * @param  int  $days
     * @return array<int, array<string, mixed>>
     */
    public function crawlerDailySummary(int $days = 14): array
    {
        $rows = CrawlerLog::selectRaw(
            'run_date,
             raw_table,
             COUNT(*) AS keyword_count,
             SUM(total_rows) AS total_rows,
             SUM(token_used) AS token_used,
             MAX(status) AS worst_status'
        )
            ->where('run_date', '>=', now()->subDays($days)->toDateString())
            ->groupBy('run_date', 'raw_table')
            ->orderByDesc('run_date')
            ->get();

        // 建立日期 → 彙總資料 Map（前端日曆格狀顯示用）
        $map = [];
        foreach ($rows as $row) {
            $date           = $row->run_date->toDateString();
            $worstStatus    = CrawlerStatus::from((int) $row->worst_status);
            $map[$date] = [
                'date'          => $date,
                'raw_table'     => $row->raw_table,
                'keyword_count' => (int) $row->keyword_count,
                'total_rows'    => (int) $row->total_rows,
                'token_used'    => (int) $row->token_used,
                'status'        => $worstStatus->value,
                'status_label'  => $worstStatus->label(),
            ];
        }

        // 填滿 N 天（無記錄的日期顯示為「未執行」）
        $result = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date       = now()->subDays($i)->toDateString();
            $result[]   = $map[$date] ?? [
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
     * 近 N 天 Token 消耗量（折線圖用）。
     *
     * @param  int  $days
     * @return array<int, array<string, mixed>>
     */
    public function tokenUsageTrend(int $days = 30): array
    {
        return CrawlerLog::selectRaw('run_date, SUM(token_used) AS token_used')
            ->where('run_date', '>=', now()->subDays($days)->toDateString())
            ->groupBy('run_date')
            ->orderBy('run_date')
            ->get()
            ->map(fn ($r) => [
                'date'       => $r->run_date->toDateString(),
                'token_used' => (int) $r->token_used,
            ])
            ->toArray();
    }

    /**
     * 首頁統計卡片數值。
     *
     * @return array<string, int>
     */
    public function overviewStats(): array
    {
        $today = now()->toDateString();

        return [
            'total_products'   => Product::active()->count(),
            'total_prices'     => ProductPrice::upcoming()->count(),
            'today_scraped'    => CrawlerLog::where('run_date', $today)->sum('total_rows'),
            'today_token_used' => CrawlerLog::where('run_date', $today)->sum('token_used'),
        ];
    }

    /**
     * 最近爬蟲記錄（逐筆，管理後台 Log 列表用）。
     *
     * @param  int  $limit
     * @return Collection<int, CrawlerLog>
     */
    public function recentLogs(int $limit = 50): Collection
    {
        return CrawlerLog::orderByDesc('created_at')
            ->limit($limit)
            ->get();
    }
}
