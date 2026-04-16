<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'product_code'   => $this->product_code,
            'product_name'   => $this->product_name,
            'keyword'        => $this->keyword,
            'destination'    => $this->destination,
            'duration_days'  => $this->duration_days,
            'airline'        => $this->airline,
            'lowest_price'   => $this->lowest_price,
            'admin_override' => $this->admin_override,
            'override_note'  => $this->when($this->admin_override, $this->override_note),
            // 列表頁只載入 upcomingPrices，詳情頁載入完整 prices
            'prices'         => ProductPriceResource::collection(
                $this->whenLoaded('upcomingPrices', $this->upcomingPrices)
                ?? $this->whenLoaded('prices', $this->prices)
                ?? collect()
            ),
        ];
    }
}
