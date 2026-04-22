<?php

namespace App\Enums;

enum CrawlerStatus: int
{
    case Running = 0;
    case Success = 1;
    case Failed  = 2;

    /** 取得中文狀態標籤 */
    public function label(): string
    {
        return match ($this) {
            self::Running => '執行中',
            self::Success => '成功',
            self::Failed  => '失敗',
        };
    }

    /** 對應 Vuetify 語義色彩 */
    public function color(): string
    {
        return match ($this) {
            self::Running => 'warning',
            self::Success => 'success',
            self::Failed  => 'error',
        };
    }
}
