<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /** GET /api/v1/products — 商品列表（含最近價格） */
    public function index(Request $request): JsonResponse
    {
        $query = Product::with(['upcomingPrices' => fn($q) => $q->limit(10)])
            ->active();

        // 關鍵字搜尋
        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('product_name', 'ilike', "%{$search}%")
                  ->orWhere('keyword', 'ilike', "%{$search}%")
                  ->orWhere('destination', 'ilike', "%{$search}%");
            });
        }

        // 目的地篩選
        if ($dest = $request->query('destination')) {
            $query->where('destination', $dest);
        }

        $products = $query->orderBy('product_code')->paginate(20);

        return response()->json([
            'success' => true,
            'data'    => $products->map(fn($p) => [
                'id'            => $p->id,
                'product_code'  => $p->product_code,
                'product_name'  => $p->product_name,
                'keyword'       => $p->keyword,
                'destination'   => $p->destination,
                'duration_days' => $p->duration_days,
                'airline'       => $p->airline,
                'lowest_price'  => $p->lowest_price,
                'admin_override'=> $p->admin_override,
                'prices'        => $p->upcomingPrices->map(fn($pr) => [
                    'go_date'        => $pr->go_date->toDateString(),
                    'price'          => $pr->price,
                    'seats_available'=> $pr->seats_available,
                ]),
            ]),
            'meta' => [
                'total'        => $products->total(),
                'current_page' => $products->currentPage(),
                'last_page'    => $products->lastPage(),
            ],
        ]);
    }

    /** GET /api/v1/products/{code} — 商品詳情 + 完整價格列表 */
    public function show(string $code): JsonResponse
    {
        $product = Product::with(['prices' => fn($q) => $q->upcoming()->orderBy('go_date')])
            ->where('product_code', $code)
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'data'    => [
                'id'             => $product->id,
                'product_code'   => $product->product_code,
                'product_name'   => $product->product_name,
                'destination'    => $product->destination,
                'duration_days'  => $product->duration_days,
                'airline'        => $product->airline,
                'admin_override' => $product->admin_override,
                'override_note'  => $product->override_note,
                'prices'         => $product->prices->map(fn($pr) => [
                    'go_date'         => $pr->go_date->toDateString(),
                    'price'           => $pr->price,
                    'seats_available' => $pr->seats_available,
                    'source_table'    => $pr->source_table,
                ]),
            ],
        ]);
    }

    /** PATCH /api/v1/products/{code}/override — 管理者手動覆蓋 AI 判斷 */
    public function override(Request $request, string $code): JsonResponse
    {
        $request->validate([
            'is_active'    => 'sometimes|boolean',
            'override_note'=> 'required|string|max:500',
        ]);

        $product = Product::where('product_code', $code)->firstOrFail();
        $product->update([
            'is_active'      => $request->boolean('is_active', $product->is_active),
            'admin_override' => true,
            'override_note'  => $request->override_note,
        ]);

        return response()->json([
            'success' => true,
            'message' => '商品已手動覆蓋',
        ]);
    }

    /** GET /api/v1/products/destinations — 所有目的地清單（篩選用） */
    public function destinations(): JsonResponse
    {
        $dests = Product::active()
            ->whereNotNull('destination')
            ->distinct()
            ->orderBy('destination')
            ->pluck('destination');

        return response()->json(['success' => true, 'data' => $dests]);
    }
}
