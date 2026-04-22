<?php

namespace App\Models;

use App\Enums\CrawlerStatus;
use Illuminate\Database\Eloquent\Model;

class CrawlerLog extends Model
{
    protected $table = 'crawler_logs';

    protected $fillable = [
        'run_date',
        'raw_table',
        'keyword',
        'status',
        'error_code',
        'error_message',
        'total_rows',
        'token_used',
    ];

    protected $casts = [
        'run_date'   => 'date',
        'status'     => CrawlerStatus::class,
        'total_rows' => 'integer',
        'token_used' => 'integer',
    ];
}
