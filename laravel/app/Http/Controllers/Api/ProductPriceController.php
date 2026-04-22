<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\UpdateProductPriceRequest;
use App\Http\Resources\ProductPriceResource;
use App\Services\ProductService;

class ProductPriceController extends Controller
{
    public function __construct(
        private readonly ProductService $productService,
    ) {}

    /** PATCH /api/v1/product-prices/{id} — 管理者調整單筆報價 */
    public function update(UpdateProductPriceRequest $request, int $id): ProductPriceResource
    {
        return new ProductPriceResource(
            $this->productService->updatePrice($id, $request)
        );
    }

    /** PATCH /api/v1/product-prices/{id}/active — 切換單筆報價上下架 */
    public function toggleActive(int $id): ProductPriceResource
    {
        return new ProductPriceResource(
            $this->productService->togglePriceActive($id)
        );
    }
}
