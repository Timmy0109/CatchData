<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductPrice extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'product_prices';

    protected $fillable = [
        'product_id', 'product_code', 'go_date',
        'price', 'seats_available', 'source_table',
        'price_change', 'previous_price', 'admin_override',
    ];

    protected $casts = [
        'go_date'         => 'date',
        'price'           => 'integer',
        'seats_available' => 'integer',
        'previous_price'  => 'integer',
    ];

    // ── 關聯 ──────────────────────────────────────────────
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    // ── Scope ─────────────────────────────────────────────
    public function scopeUpcoming($query)
    {
        return $query->where('go_date', '>=', now()->toDateString());
    }
}
