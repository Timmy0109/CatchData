<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductPrice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductPrice>
 */
class ProductPriceFactory extends Factory
{
    protected $model = ProductPrice::class;

    public function definition(): array
    {
        return [
            'product_id'      => Product::factory(),
            'product_code'    => $this->faker->bothify('??-####'),
            'go_date'         => $this->faker->dateTimeBetween('+1 month', '+6 months')->format('Y-m-d'),
            'price'           => $this->faker->numberBetween(8000, 20000),
            'seats_available' => $this->faker->numberBetween(1, 9),
            'source_table'    => 'raw_travel_data_' . now()->format('Ymd'),
        ];
    }
}
