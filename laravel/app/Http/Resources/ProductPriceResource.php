<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductPriceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'go_date'         => $this->go_date->toDateString(),
            'price'           => $this->price,
            'seats_available' => $this->seats_available,
            'price_change'    => $this->price_change,
            'previous_price'  => $this->previous_price,
            'admin_override'  => $this->admin_override,
            'deleted_at'      => $this->deleted_at?->toDateTimeString(),
            'source_table'    => $this->when(
                $request->routeIs('products.show'),
                $this->source_table
            ),
        ];
    }
}
