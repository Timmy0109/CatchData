<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScraperTrigger extends Model
{
    protected $fillable = [
        'status',
        'triggered_by',
        'started_at',
        'finished_at',
        'error_message',
        'total_rows',
    ];

    protected $casts = [
        'started_at'  => 'datetime',
        'finished_at' => 'datetime',
    ];
}
