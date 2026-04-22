<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListProductRequest;
use App\Http\Requests\Api\OverrideProductRequest;
use App\Http\Requests\Api\ShowProductRequest;
use App\Http\Resources\ProductPriceResource;
use App\Http\Resources\ProductResource;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $productService,
    ) {}

    /** GET /api/v1/products — 商品列表（含最近報價預覽） */
    public function index(ListProductRequest $request): AnonymousResourceCollection
    {
        $paginator = $this->productService->list($request);

        return ProductResource::collection($paginator);
    }

    /** GET /api/v1/products/destinations — 所有目的地清單（篩選用） */
    public function destinations(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => $this->productService->destinations(),
        ]);
    }

    /** GET /api/v1/products/{code} — 商品詳情 + 報價列表（支援日期範圍篩選） */
    public function show(ShowProductRequest $request, string $code): ProductResource
    {
        return new ProductResource(
            $this->productService->findByCode($code, $request)
        );
    }

    /** PATCH /api/v1/products/{code}/active — 切換上下架狀態 */
    public function toggleActive(string $code): JsonResponse
    {
        $product = $this->productService->toggleActive($code);

        return response()->json([
            'success'   => true,
            'is_active' => $product->is_active,
        ]);
    }

    /** PATCH /api/v1/products/{code}/override — 管理者手動覆蓋 */
    public function override(OverrideProductRequest $request, string $code): JsonResponse
    {
        $this->productService->override($code, $request);

        return response()->json([
            'success' => true,
            'message' => '商品已手動覆蓋',
        ]);
    }
}
