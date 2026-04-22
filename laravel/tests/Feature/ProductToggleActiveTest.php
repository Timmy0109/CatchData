<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductPrice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductToggleActiveTest extends TestCase
{
    use RefreshDatabase;

    // ── Fixture ───────────────────────────────────────────────

    private function makeProduct(bool $isActive = true): Product
    {
        return Product::factory()->create(['is_active' => $isActive]);
    }

    // ── 商品上下架 toggle ──────────────────────────────────────

    /** 上架商品呼叫 toggle → 變為下架 */
    public function test_it_deactivates_an_active_product(): void
    {
        $product = $this->makeProduct(true);

        $response = $this->patchJson("/api/v1/products/{$product->product_code}/active");

        $response->assertOk()
                 ->assertJsonPath('is_active', false);

        $this->assertDatabaseHas('products', [
            'product_code' => $product->product_code,
            'is_active'    => false,
        ]);
    }

    /** 下架商品呼叫 toggle → 變為上架 */
    public function test_it_activates_an_inactive_product(): void
    {
        $product = $this->makeProduct(false);

        $response = $this->patchJson("/api/v1/products/{$product->product_code}/active");

        $response->assertOk()
                 ->assertJsonPath('is_active', true);

        $this->assertDatabaseHas('products', [
            'product_code' => $product->product_code,
            'is_active'    => true,
        ]);
    }

    /** 不存在的商品代碼應回傳 404 */
    public function test_it_returns_404_for_non_existent_product(): void
    {
        $this->patchJson('/api/v1/products/NOT_EXIST/active')
             ->assertNotFound();
    }

    /** 下架商品仍出現在商品列表中（is_active = false） */
    public function test_inactive_product_still_appears_in_list(): void
    {
        $active   = $this->makeProduct(true);
        $inactive = $this->makeProduct(false);

        $response = $this->getJson('/api/v1/products');

        $response->assertOk();

        $codes = collect($response->json('data'))->pluck('product_code');
        $this->assertTrue($codes->contains($active->product_code));
        $this->assertTrue($codes->contains($inactive->product_code));
    }

    /** 下架商品在列表中 is_active 為 false */
    public function test_inactive_product_has_correct_is_active_flag_in_list(): void
    {
        $product = $this->makeProduct(false);

        $response = $this->getJson('/api/v1/products');

        $response->assertOk();

        $found = collect($response->json('data'))
            ->firstWhere('product_code', $product->product_code);

        $this->assertNotNull($found);
        $this->assertFalse($found['is_active']);
    }

    /** 商品詳情回傳正確的 is_active 狀態 */
    public function test_product_detail_returns_is_active(): void
    {
        $product = $this->makeProduct(false);

        $response = $this->getJson("/api/v1/products/{$product->product_code}");

        $response->assertOk()
                 ->assertJsonPath('data.is_active', false);
    }
}
