<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CrawlerLog extends Model
{
    protected $table = 'crawler_logs';

    protected $fillable = [
        'run_date', 'raw_table', 'keyword',
        'status', 'error_code', 'error_message',
        'total_rows', 'token_used',
    ];

    protected $casts = [
        'run_date'   => 'date',
        'status'     => 'integer',
        'total_rows' => 'integer',
        'token_used' => 'integer',
    ];

    // status 常數
    const STATUS_RUNNING = 0;
    const STATUS_SUCCESS = 1;
    const STATUS_FAILED  = 2;

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_RUNNING => '執行中',
            self::STATUS_SUCCESS => '成功',
            self::STATUS_FAILED  => '失敗',
            default => '未知',
        };
    }

    /** 最近 N 天的執行記錄（依日期分組彙總） */
    public static function dailySummary(int $days = 14): \Illuminate\Support\Collection
    {
        return self::selectRaw(
            "run_date,
             raw_table,
             COUNT(*) AS keyword_count,
             SUM(total_rows) AS total_rows,
             SUM(token_used) AS token_used,
             MAX(status) AS worst_status"
        )
            ->where('run_date', '>=', now()->subDays($days)->toDateString())
            ->groupBy('run_date', 'raw_table')
            ->orderByDesc('run_date')
            ->get();
    }
}
