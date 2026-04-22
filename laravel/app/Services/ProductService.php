<?php

namespace App\Services;

use App\Http\Requests\Api\ListProductRequest;
use App\Http\Requests\Api\OverrideProductRequest;
use App\Http\Requests\Api\ShowProductRequest;
use App\Http\Requests\Api\UpdateProductPriceRequest;
use App\Models\Product;
use App\Models\ProductPrice;
use Illuminate\Pagination\LengthAwarePaginator;

class ProductService
{
    private const PAGE_SIZE          = 20;
    private const PRICE_PREVIEW_LIMIT = 10;

    /**
     * 取得商品分頁列表（含最近報價預覽）。
     * 支援關鍵字搜尋、目的地篩選、出發日期範圍篩選。
     *
     * @param  ListProductRequest  $request
     * @return LengthAwarePaginator<Product>
     */
    public function list(ListProductRequest $request): LengthAwarePaginator
    {
        $goDate  = $request->string('go_date')->trim()->value() ?: null;
        $dateEnd = $request->string('go_date_end')->trim()->value() ?: null;

        // eager load：依日期範圍決定載入哪段價格
        $query = Product::with([
            'upcomingPrices' => function ($q) use ($goDate, $dateEnd) {
                $q->whereNull('deleted_at')
                  ->where('go_date', '>=', $goDate ?? now()->toDateString())
                  ->when($dateEnd, fn ($q) => $q->where('go_date', '<=', $dateEnd))
                  ->orderBy('go_date')
                  ->limit(self::PRICE_PREVIEW_LIMIT);
            },
        ]);

        // 關鍵字搜尋
        if ($search = $request->string('search')->trim()->value()) {
            $query->where(function ($q) use ($search) {
                $q->where('product_name', 'ilike', "%{$search}%")
                  ->orWhere('keyword',      'ilike', "%{$search}%")
                  ->orWhere('destination',  'ilike', "%{$search}%");
            });
        }

        // 目的地篩選
        if ($dest = $request->string('destination')->trim()->value()) {
            $query->where('destination', $dest);
        }

        // 出發日期範圍篩選：只回傳在該範圍內有價格的商品
        if ($goDate) {
            $query->whereHas('prices', function ($q) use ($goDate, $dateEnd) {
                $q->whereNull('deleted_at')
                  ->where('go_date', '>=', $goDate)
                  ->when($dateEnd, fn ($q) => $q->where('go_date', '<=', $dateEnd));
            });
        }

        return $query->orderBy('product_code')->paginate(self::PAGE_SIZE);
    }

    /**
     * 取得商品詳情（含報價列表）。
     * 若傳入日期範圍，只回傳該範圍內的報價；否則回傳全部未來報價。
     *
     * @param  string              $code
     * @param  ShowProductRequest  $request
     * @return Product
     */
    public function findByCode(string $code, ShowProductRequest $request): Product
    {
        $goDate  = $request->string('go_date')->trim()->value() ?: null;
        $dateEnd = $request->string('go_date_end')->trim()->value() ?: null;

        return Product::with([
            'prices' => function ($q) use ($goDate, $dateEnd) {
                $q->withTrashed()
                  ->where('go_date', '>=', $goDate ?? now()->toDateString())
                  ->when($dateEnd, fn ($q) => $q->where('go_date', '<=', $dateEnd))
                  ->orderBy('go_date');
            },
        ])
            ->where('product_code', $code)
            ->firstOrFail();
    }

    /**
     * 管理者手動覆蓋商品狀態與備註。
     *
     * @param  string                  $code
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
     * 切換商品上下架狀態。
     *
     * @param  string  $code
     * @return Product
     */
    public function toggleActive(string $code): Product
    {
        $product = Product::where('product_code', $code)->firstOrFail();
        $product->update(['is_active' => ! $product->is_active]);

        return $product->fresh();
    }

    /**
     * 管理者手動調整單筆報價（price / seats_available），並鎖定防爬蟲覆蓋。
     *
     * @param  int                       $priceId
     * @param  UpdateProductPriceRequest $request
     * @return ProductPrice
     */
    public function updatePrice(int $priceId, UpdateProductPriceRequest $request): ProductPrice
    {
        $price = ProductPrice::withTrashed()->findOrFail($priceId);

        $price->update([
            'price'           => $request->integer('price', $price->price),
            'seats_available' => $request->integer('seats_available', $price->seats_available),
            'admin_override'  => true,
        ]);

        return ProductPrice::withTrashed()->find($price->id) ?? $price;
    }

    /**
     * 切換單筆報價的上下架狀態（SoftDelete / Restore）。
     *
     * @param  int  $priceId
     * @return ProductPrice
     */
    public function togglePriceActive(int $priceId): ProductPrice
    {
        $price = ProductPrice::withTrashed()->findOrFail($priceId);

        if ($price->trashed()) {
            $price->restore();
        } else {
            $price->delete();
        }

        return $price->refresh();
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
