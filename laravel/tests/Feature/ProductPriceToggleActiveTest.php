<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductPrice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductPriceToggleActiveTest extends TestCase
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
        ], $overrides));
    }

    // ── 單筆報價上下架 ─────────────────────────────────────────

    /** 上架中的報價呼叫 toggle → soft delete（下架） */
    public function test_it_soft_deletes_an_active_price(): void
    {
        $price = $this->makePrice();

        $response = $this->patchJson("/api/v1/product-prices/{$price->id}/active");

        $response->assertOk()
                 ->assertJsonPath('data.deleted_at', fn ($v) => $v !== null);

        $this->assertSoftDeleted('product_prices', ['id' => $price->id]);
    }

    /** 已下架報價呼叫 toggle → restore（上架） */
    public function test_it_restores_a_soft_deleted_price(): void
    {
        $price = $this->makePrice();
        $price->delete();

        $response = $this->patchJson("/api/v1/product-prices/{$price->id}/active");

        $response->assertOk()
                 ->assertJsonPath('data.deleted_at', null);

        $this->assertDatabaseHas('product_prices', [
            'id'         => $price->id,
            'deleted_at' => null,
        ]);
    }

    /** 不存在的 id 應回傳 404 */
    public function test_it_returns_404_for_non_existent_price(): void
    {
        $this->patchJson('/api/v1/product-prices/999999/active')
             ->assertNotFound();
    }

    /** 商品詳情回傳時，下架的報價仍顯示（含 deleted_at） */
    public function test_detail_includes_soft_deleted_prices(): void
    {
        $product = Product::factory()->create(['product_code' => 'X001', 'is_active' => true]);

        $active  = ProductPrice::factory()->create([
            'product_id'   => $product->id,
            'product_code' => 'X001',
            'go_date'      => '2026-09-01',
        ]);
        $deleted = ProductPrice::factory()->create([
            'product_id'   => $product->id,
            'product_code' => 'X001',
            'go_date'      => '2026-09-15',
        ]);
        $deleted->delete();

        $response = $this->getJson('/api/v1/products/X001');

        $response->assertOk();

        $prices = collect($response->json('data.prices'));
        $this->assertCount(2, $prices);

        $deletedPrice = $prices->firstWhere('go_date', '2026-09-15');
        $this->assertNotNull($deletedPrice['deleted_at']);

        $activePrice = $prices->firstWhere('go_date', '2026-09-01');
        $this->assertNull($activePrice['deleted_at']);
    }

    /** 已下架報價不出現在商品列表的 prices 預覽中 */
    public function test_list_excludes_soft_deleted_prices_in_preview(): void
    {
        $product = Product::factory()->create(['product_code' => 'Y001', 'is_active' => true]);

        ProductPrice::factory()->create([
            'product_id'   => $product->id,
            'product_code' => 'Y001',
            'go_date'      => '2026-10-01',
        ]);
        $deleted = ProductPrice::factory()->create([
            'product_id'   => $product->id,
            'product_code' => 'Y001',
            'go_date'      => '2026-10-15',
        ]);
        $deleted->delete();

        $response = $this->getJson('/api/v1/products');

        $response->assertOk();

        $found  = collect($response->json('data'))->firstWhere('product_code', 'Y001');
        $prices = collect($found['prices']);

        $this->assertCount(1, $prices);
        $this->assertEquals('2026-10-01', $prices->first()['go_date']);
    }
}
