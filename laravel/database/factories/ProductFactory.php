<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'product_code' => $this->faker->unique()->numerify('P######'),
            'product_name' => $this->faker->sentence(4),
            'keyword'      => $this->faker->words(3, true),
            'destination'  => $this->faker->randomElement(['日本', '韓國', '沖繩', '新加坡']),
            'duration_days' => $this->faker->randomElement([4, 5, 6]),
            'airline'      => $this->faker->randomElement(['樂桃航空', '台灣虎航', '酷航']),
            'is_active'    => true,
            'admin_override' => false,
            'override_note'  => null,
        ];
    }
}
