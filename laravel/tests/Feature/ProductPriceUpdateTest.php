<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductPrice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductPriceUpdateTest extends TestCase
{
    use RefreshDatabase;

    // ── Fixture ───────────────────────────────────────────────

    private function makePrice(array $overrides = []): ProductPrice
    {
        $product = Product::factory()->create(['is_active' => true]);

        return ProductPrice::factory()->create(array_merge([
            'product_id'   => $product->id,
            'product_code' => $product->product_code,
            'go_date'      => '2026-08-01',
            'price'        => 15000,
            'seats_available' => 5,
        ], $overrides));
    }

    // ── 報價調整 ──────────────────────────────────────────────

    /** 成功更新 price */
    public function test_it_updates_price_successfully(): void
    {
        $price = $this->makePrice();

        $response = $this->patchJson("/api/v1/product-prices/{$price->id}", [
            'price' => 12000,
        ]);

        $response->assertOk()
                 ->assertJsonPath('data.price', 12000);

        $this->assertDatabaseHas('product_prices', [
            'id'    => $price->id,
            'price' => 12000,
        ]);
    }

    /** 成功更新 seats_available */
    public function test_it_updates_seats_available_successfully(): void
    {
        $price = $this->makePrice();

        $response = $this->patchJson("/api/v1/product-prices/{$price->id}", [
            'seats_available' => 9,
        ]);

        $response->assertOk()
                 ->assertJsonPath('data.seats_available', 9);
    }

    /** 更新後 admin_override 自動設為 true */
    public function test_it_sets_admin_override_flag(): void
    {
        $price = $this->makePrice();
        $this->assertFalse((bool) $price->admin_override);

        $this->patchJson("/api/v1/product-prices/{$price->id}", ['price' => 9999]);

        $this->assertDatabaseHas('product_prices', [
            'id'             => $price->id,
            'admin_override' => true,
        ]);
    }

    /** price < 1 應回傳 422 */
    public function test_it_returns_422_when_price_is_zero(): void
    {
        $price = $this->makePrice();

        $this->patchJson("/api/v1/product-prices/{$price->id}", ['price' => 0])
             ->assertUnprocessable()
             ->assertJsonValidationErrors(['price']);
    }

    /** seats_available < 0 應回傳 422 */
    public function test_it_returns_422_when_seats_is_negative(): void
    {
        $price = $this->makePrice();

        $this->patchJson("/api/v1/product-prices/{$price->id}", ['seats_available' => -1])
             ->assertUnprocessable()
             ->assertJsonValidationErrors(['seats_available']);
    }

    /** 不存在的 id 應回傳 404 */
    public function test_it_returns_404_for_non_existent_price(): void
    {
        $this->patchJson('/api/v1/product-prices/999999', ['price' => 10000])
             ->assertNotFound();
    }

    /** 同時更新 price 與 seats_available */
    public function test_it_updates_both_price_and_seats(): void
    {
        $price = $this->makePrice();

        $response = $this->patchJson("/api/v1/product-prices/{$price->id}", [
            'price'           => 8800,
            'seats_available' => 3,
        ]);

        $response->assertOk()
                 ->assertJsonPath('data.price', 8800)
                 ->assertJsonPath('data.seats_available', 3);
    }

    /** 已下架（soft deleted）的報價仍可更新 */
    public function test_it_can_update_a_soft_deleted_price(): void
    {
        $price = $this->makePrice();
        $price->delete();

        $response = $this->patchJson("/api/v1/product-prices/{$price->id}", [
            'price' => 7777,
        ]);

        $response->assertOk()
                 ->assertJsonPath('data.price', 7777);
    }
}
