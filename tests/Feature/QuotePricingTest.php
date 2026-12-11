<?php

namespace Tests\Feature;

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Package;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuotePricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_quote_product_is_hidden_from_public_links_and_search(): void
    {
        $product = Product::factory()->create(['price' => '0.00', 'sale_price' => null]);
        $this->get(route('products.show', $product))->assertNotFound();
        $this->get(route('quote.create', ['product' => $product->slug]))->assertNotFound();
        $this->get(route('shop'))->assertOk()->assertDontSee($product->name_en);
        $this->assertFalse($product->isAvailable());
    }

    public function test_quote_product_cannot_enter_the_cart(): void
    {
        $product = Product::factory()->create(['price' => '0.00']);
        $this->post(route('cart.add'), ['type' => 'product', 'cartable' => $product->id, 'quantity' => 1])
            ->assertRedirect()->assertSessionHas('error', __('store.quote_required'));
        $this->assertSame([], app(CartService::class)->rawEntries());
    }

    public function test_price_change_to_quote_rejects_an_existing_cart_at_checkout_without_creating_an_order(): void
    {
        $product = Product::factory()->create(['price' => '25.00', 'sale_price' => null]);
        $this->post(route('cart.add'), ['type' => 'product', 'cartable' => $product->id, 'quantity' => 1]);
        $product->update(['price' => '0.00']);
        $this->get(route('cart.index'))->assertOk()->assertSee('Request a quote')->assertDontSee('href="'.route('checkout.index').'"', false);
        $this->get(route('checkout.index'))->assertRedirect(route('cart.index'))->assertSessionHas('error', __('store.quote_required'));
        $this->post(route('checkout.store'), [
            'customer_name' => 'Buyer', 'phone' => '01012345678', 'governorate' => 'Cairo',
            'city' => 'Cairo', 'address_line' => 'Example street', 'payment_method' => 'cash_on_delivery',
        ])->assertRedirect()->assertSessionHas('error', __('store.quote_required'));
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertSame($product->stock_quantity, $product->fresh()->stock_quantity);
    }

    public function test_component_repricing_to_quote_blocks_an_existing_package_checkout_page(): void
    {
        $component = Product::factory()->create(['price' => '100.00', 'sale_price' => null]);
        $package = Package::factory()->create(['base_price' => null, 'use_component_pricing' => true, 'discount_amount' => '0.00']);
        $package->items()->create(['product_id' => $component->id, 'quantity' => 4]);
        $this->post(route('cart.add'), ['type' => 'package', 'cartable' => $package->id, 'quantity' => 1])->assertRedirect();
        $component->update(['price' => '0.00']);
        $this->get(route('checkout.index'))->assertRedirect(route('cart.index'))->assertSessionHas('error', __('store.quote_required'));
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_component_quote_propagates_but_independent_package_prices_are_preserved(): void
    {
        $product = Product::factory()->create(['price' => '0.00']);
        $package = Package::factory()->create(['base_price' => null, 'use_component_pricing' => true, 'discount_amount' => '0.00']);
        $package->items()->create(['product_id' => $product->id, 'quantity' => 4]);
        $this->assertTrue($package->requiresQuote());
        $this->assertSame('0.00', $package->displayPrice());
        $this->get(route('packages.show', $package))->assertNotFound();
        $this->get(route('quote.create', ['package' => $package->slug]))->assertNotFound();
        $package->update(['base_price' => '1999.95', 'use_component_pricing' => false]);
        $this->assertFalse($package->requiresQuote());
        $this->assertFalse($package->isAvailable());
        $this->assertSame('1999.95', $package->displayPrice());
    }

    public function test_unverified_component_kit_does_not_display_a_partial_total(): void
    {
        $product = Product::factory()->create(['price' => '100.01']);
        $package = Package::factory()->create(['base_price' => '0.00', 'use_component_pricing' => true, 'discount_amount' => '0.00']);
        $package->items()->create(['product_id' => $product->id, 'quantity' => 3]);
        $this->assertSame('300.03', $package->componentsTotal());
        $this->assertTrue($package->requiresQuote());
        $this->assertSame('0.00', $package->displayPrice());
    }

    public function test_admin_can_set_quote_pricing_then_enable_purchasing_even_without_stock(): void
    {
        $admin = User::factory()->admin()->create();
        $data = ['category_id' => Category::factory()->create()->id, 'sku' => 'QUOTE-NEW', 'name_ar' => 'معدات', 'name_en' => 'Equipment', 'price' => '0.00', 'low_stock_threshold' => 5, 'status' => 'active', 'type' => 'simple', 'stock_quantity' => 0];
        $this->actingAs($admin)->post(route('admin.products.store'), $data)->assertRedirect()->assertSessionHasNoErrors();
        $product = Product::query()->where('sku', 'QUOTE-NEW')->firstOrFail();
        $this->assertTrue($product->requiresQuote());
        $this->put(route('admin.products.update', $product), array_replace($data, ['price' => '12.34']))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertTrue($product->fresh()->isAvailable());
        $this->assertSame('12.34', $product->fresh()->displayPrice());
        $this->put(route('admin.products.update', $product), array_replace($data, ['price' => '12.34', 'sale_price' => '0']))->assertSessionHasErrors('sale_price');
        $this->put(route('admin.products.update', $product), array_replace($data, ['price' => '12.345']))->assertSessionHasErrors('price');
    }

    public function test_drafts_cannot_be_prefilled_in_public_quotes(): void
    {
        $product = Product::factory()->create(['status' => ProductStatus::Draft]);
        $this->get(route('quote.create', ['product' => $product->slug]))->assertNotFound();
    }
}
