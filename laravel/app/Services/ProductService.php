<?php

namespace App\Services;

use App\Http\Requests\Api\ListProductRequest;
use App\Http\Requests\Api\OverrideProductRequest;
use App\Models\Product;
use Illuminate\Pagination\LengthAwarePaginator;

class ProductService
{
    private const PAGE_SIZE = 20;
    private const PRICE_PREVIEW_LIMIT = 10;

    /**
     * 取得商品分頁列表（含最近報價預覽）。
     *
     * @param  ListProductRequest  $request
     * @return LengthAwarePaginator<Product>
     */
    public function list(ListProductRequest $request): LengthAwarePaginator
    {
        $query = Product::with([
            'upcomingPrices' => fn ($q) => $q->limit(self::PRICE_PREVIEW_LIMIT),
        ])->active();

        if ($search = $request->string('search')->trim()->value()) {
            $query->where(function ($q) use ($search) {
                $q->where('product_name', 'ilike', "%{$search}%")
                  ->orWhere('keyword', 'ilike', "%{$search}%")
                  ->orWhere('destination', 'ilike', "%{$search}%");
            });
        }

        if ($dest = $request->string('destination')->trim()->value()) {
            $query->where('destination', $dest);
        }

        return $query->orderBy('product_code')->paginate(self::PAGE_SIZE);
    }

    /**
     * 取得商品詳情（含完整未來出發日報價）。
     *
     * @param  string  $code  商品代碼
     * @return Product
     */
    public function findByCode(string $code): Product
    {
        return Product::with([
            'prices' => fn ($q) => $q->upcoming()->orderBy('go_date'),
        ])
            ->where('product_code', $code)
            ->firstOrFail();
    }

    /**
     * 管理者手動覆蓋商品狀態與備註。
     *
     * @param  string                  $code     商品代碼
     * @param  OverrideProductRequest  $request
     * @return Product
     */
    public function override(string $code, OverrideProductRequest $request): Product
    {
        $product = Product::where('product_code', $code)->firstOrFail();

        $product->update([
            'is_active'      => $request->boolean('is_active', $product->is_active),
            'admin_override' => true,
            'override_note'  => $request->string('override_note')->trim()->value(),
        ]);

        return $product->fresh();
    }

    /**
     * 取得所有有效目的地清單（篩選用）。
     *
     * @return \Illuminate\Support\Collection<int, string>
     */
    public function destinations(): \Illuminate\Support\Collection
    {
        return Product::active()
            ->whereNotNull('destination')
            ->distinct()
            ->orderBy('destination')
            ->pluck('destination');
    }
}
