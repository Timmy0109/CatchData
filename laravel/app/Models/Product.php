<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'products';

    protected $fillable = [
        'product_code', 'product_name', 'keyword',
        'destination', 'duration_days', 'airline',
        'is_active', 'admin_override', 'override_note',
    ];

    protected $casts = [
        'is_active'      => 'boolean',
        'admin_override' => 'boolean',
        'duration_days'  => 'integer',
    ];

    // ── 關聯 ──────────────────────────────────────────────
    public function prices()
    {
        return $this->hasMany(ProductPrice::class, 'product_id');
    }

    /** 最近 30 天有效價格（依出發日期升冪） */
    public function upcomingPrices()
    {
        return $this->prices()
            ->whereNull('deleted_at')
            ->where('go_date', '>=', now()->toDateString())
            ->orderBy('go_date');
    }

    /** 取得目前最低有效報價 */
    public function getLowestPriceAttribute(): ?int
    {
        return $this->prices()
            ->whereNull('deleted_at')
            ->where('go_date', '>=', now()->toDateString())
            ->min('price');
    }

    // ── Scope ─────────────────────────────────────────────
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
