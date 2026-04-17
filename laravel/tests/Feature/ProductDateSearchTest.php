<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductPrice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductDateSearchTest extends TestCase
{
    use RefreshDatabase;

    // ── Fixture ───────────────────────────────────────────────

    private function createProductWithPrice(string $code, string $goDate, int $price = 10000): Product
    {
        $product = Product::factory()->create([
            'product_code' => $code,
            'is_active'    => true,
        ]);

        ProductPrice::factory()->create([
            'product_id'   => $product->id,
            'product_code' => $code,
            'go_date'      => $goDate,
            'price'        => $price,
        ]);

        return $product;
    }

    // ── 測試案例 ──────────────────────────────────────────────

    /** 無日期篩選應回傳所有 active 商品 */
    public function test_it_returns_all_active_products_when_no_date_filter(): void
    {
        $this->createProductWithPrice('P001', '2026-06-01');
        $this->createProductWithPrice('P002', '2026-07-01');

        $response = $this->getJson('/api/v1/products');

        $response->assertOk()
                 ->assertJsonPath('meta.total', 2);
    }

    /** go_date 篩選：應只回傳該日期（含）之後有出發價格的商品 */
    public function test_it_filters_products_by_go_date(): void
    {
        $this->createProductWithPrice('P001', '2026-05-01');  // 不符合
        $this->createProductWithPrice('P002', '2026-07-15');  // 符合

        $response = $this->getJson('/api/v1/products?go_date=2026-07-01');

        $response->assertOk()
                 ->assertJsonPath('meta.total', 1)
                 ->assertJsonPath('data.0.product_code', 'P002');
    }

    /** go_date + go_date_end：應只回傳日期範圍內有價格的商品 */
    public function test_it_filters_products_by_date_range(): void
    {
        $this->createProductWithPrice('P001', '2026-05-01');  // 範圍前，不符合
        $this->createProductWithPrice('P002', '2026-06-15');  // 範圍內，符合
        $this->createProductWithPrice('P003', '2026-08-01');  // 範圍後，不符合

        $response = $this->getJson('/api/v1/products?go_date=2026-06-01&go_date_end=2026-06-30');

        $response->assertOk()
                 ->assertJsonPath('meta.total', 1)
                 ->assertJsonPath('data.0.product_code', 'P002');
    }

    /** go_date_end 早於 go_date 時應回傳 422 驗證錯誤 */
    public function test_it_returns_422_when_go_date_end_is_before_go_date(): void
    {
        $response = $this->getJson('/api/v1/products?go_date=2026-06-30&go_date_end=2026-06-01');

        $response->assertUnprocessable()
                 ->assertJsonValidationErrors(['go_date_end']);
    }

    /** go_date 格式錯誤時應回傳 422 */
    public function test_it_returns_422_when_go_date_format_is_invalid(): void
    {
        $response = $this->getJson('/api/v1/products?go_date=2026/06/01');

        $response->assertUnprocessable()
                 ->assertJsonValidationErrors(['go_date']);
    }

    /** 日期篩選結果中的 prices 預覽 chip 只應包含範圍內的出發日 */
    public function test_it_returns_prices_within_date_range_in_preview(): void
    {
        $product = Product::factory()->create([
            'product_code' => 'P001',
            'is_active'    => true,
        ]);

        // 建立兩筆價格：一筆在範圍內、一筆在範圍外
        ProductPrice::factory()->create([
            'product_id'   => $product->id,
            'product_code' => 'P001',
            'go_date'      => '2026-06-10',
            'price'        => 9000,
        ]);
        ProductPrice::factory()->create([
            'product_id'   => $product->id,
            'product_code' => 'P001',
            'go_date'      => '2026-08-01',
            'price'        => 11000,
        ]);

        $response = $this->getJson('/api/v1/products?go_date=2026-06-01&go_date_end=2026-06-30');

        $response->assertOk();

        $prices = $response->json('data.0.prices');

        $this->assertCount(1, $prices);
        $this->assertEquals('2026-06-10', $prices[0]['go_date']);
    }
}
