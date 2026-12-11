<?php

namespace Tests\Feature;

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Package;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_deactivation_hides_descendants_everywhere_without_changing_product_status(): void
    {
        $parent = Category::factory()->create();
        $child = Category::factory()->childOf($parent)->create();
        $product = Product::factory()->for($child)->create(['stock_quantity' => 0]);
        $this->get(route('products.show', $product))->assertOk();
        $parent->update(['is_active' => false]);
        $this->get(route('products.show', $product))->assertNotFound();
        $this->get(route('categories.show', $child))->assertNotFound();
        $this->getJson(route('shop', ['q' => $product->sku]))->assertOk()->assertJsonPath('results', fn (string $html): bool => ! str_contains($html, $product->sku));
        $this->post(route('cart.add'), ['type' => 'product', 'cartable' => $product->id, 'quantity' => 1])->assertSessionHas('error');
        $this->assertSame(ProductStatus::Active, $product->fresh()->status);
    }

    public function test_zero_prices_are_hidden_and_existing_cart_cannot_checkout_after_deactivation(): void
    {
        $zero = Product::factory()->create(['price' => 0]);
        $priced = Product::factory()->create(['price' => 100]);
        $this->get(route('products.show', $zero))->assertNotFound();
        $this->get(route('quote.create', ['product' => $zero->slug]))->assertNotFound();
        $this->post(route('cart.add'), ['type' => 'product', 'cartable' => $priced->id, 'quantity' => 1]);
        $priced->category->update(['is_active' => false]);
        $this->get(route('checkout.index'))->assertRedirect(route('cart.index'));
    }

    public function test_package_visibility_preserves_independent_price_and_rejects_hidden_components(): void
    {
        $product = Product::factory()->create(['price' => 100]);
        $package = Package::factory()->create(['use_component_pricing' => false, 'base_price' => 500]);
        $package->items()->create(['product_id' => $product->id, 'quantity' => 2]);
        $this->get(route('packages.show', $package))->assertOk();
        $product->update(['price' => 0]);
        $this->get(route('packages.show', $package))->assertNotFound();
        $this->assertSame('500.00', $package->fresh()->base_price);
        $this->assertSame(0, Package::query()->visibleToShoppers()->count());
    }

    public function test_shop_fragments_preserve_filters_and_parent_descendants(): void
    {
        $parent = Category::factory()->create();
        $child = Category::factory()->childOf($parent)->create();
        Product::factory()->for($child)->create(['name_en' => 'Matching camera', 'price' => '150.00']);
        Product::factory()->create(['name_en' => 'Matching unrelated', 'price' => '150.00']);
        $this->getJson(route('shop', ['category' => $parent->id, 'q' => 'Matching', 'min_price' => 100, 'max_price' => 200, 'sort' => 'price_asc']))->assertOk()
            ->assertJsonStructure(['controls', 'results'])->assertJsonPath('results', fn (string $html): bool => str_contains($html, 'Matching camera') && ! str_contains($html, 'Matching unrelated'));
    }
}
