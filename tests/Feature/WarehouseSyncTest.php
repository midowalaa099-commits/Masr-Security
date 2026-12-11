<?php

namespace Tests\Feature;

use App\Enums\ProductSource;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Package;
use App\Models\Product;
use App\Models\User;
use App\Services\WarehouseSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class WarehouseSyncTest extends TestCase
{
    use RefreshDatabase;

    /** @param list<array<string, mixed>> $rows @return array<string, mixed> */
    private function manifest(array $rows): array
    {
        return ['source_sha256' => hash('sha256', json_encode($rows)), 'rows' => $rows];
    }

    public function test_matching_keeps_model_variants_stock_prices_and_replay_safe(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $product = Product::factory()->create(['sku' => 'ED-EXISTING', 'model_number' => 'DS-2CD(2.8mm)(C)', 'price' => '100.00', 'stock_quantity' => 8, 'sale_price' => '80.00']);
        $variant = Product::factory()->create(['model_number' => 'DS-2CD(4mm)(C)', 'price' => '200.00']);
        $manifest = $this->manifest([['kind' => 'header'], ['kind' => 'item', 'warehouse_id' => '125', 'model' => ' ds-2cd (2.8mm)(c) ', 'selling_price' => '125.555'], ['kind' => 'item', 'warehouse_id' => '126', 'model' => $variant->model_number, 'selling_price' => 0], ['kind' => 'total']]);
        $sync = app(WarehouseSync::class);
        $preview = $sync->preview($manifest);
        $this->assertSame(['skip', 'price', 'matched', 'skip'], array_column($preview['rows'], 'action'));
        $sync->apply($manifest, $preview['token']);
        $this->assertSame('125.56', $product->fresh()->price);
        $this->assertSame('80.00', $product->fresh()->sale_price);
        $this->assertSame(8, $product->fresh()->stock_quantity);
        $this->assertSame('ED-EXISTING', $product->fresh()->sku);
        $this->assertSame('200.00', $variant->fresh()->price);
        $product->update(['price' => '333.00']);
        $this->assertTrue($sync->apply($manifest, $preview['token'])['already_applied']);
        $this->assertSame('333.00', $product->fresh()->price);
        $this->assertSame(2, Product::query()->count());
    }

    public function test_cleanup_deletes_only_unused_zero_prices_and_preserves_package_configuration(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $unused = Product::factory()->create(['price' => 0, 'source' => ProductSource::WarehouseSync]);
        $component = Product::factory()->create(['price' => 0, 'source' => ProductSource::WarehouseSync]);
        $priced = Product::factory()->create(['price' => 100]);
        $package = Package::factory()->create(['use_component_pricing' => true, 'base_price' => null, 'discount_amount' => 0]);
        $package->items()->create(['product_id' => $component->id, 'quantity' => 2]);
        $independent = Package::factory()->create(['use_component_pricing' => false, 'base_price' => '800.00']);
        $independent->items()->create(['product_id' => $priced->id, 'quantity' => 1]);
        $manifest = $this->manifest([['kind' => 'item', 'warehouse_id' => '1', 'model' => $priced->model_number, 'selling_price' => 0]]);
        $sync = app(WarehouseSync::class);
        $preview = $sync->preview($manifest);
        $this->assertSame(['delete', 'draft'], array_column($preview['cleanup'], 'action'));
        $sync->apply($manifest, $preview['token']);
        $this->assertModelMissing($unused);
        $this->assertSame(ProductStatus::Draft, $component->fresh()->status);
        $this->assertSame(ProductStatus::Inactive, $package->fresh()->status);
        $this->assertSame(2, $package->items()->first()->quantity);
        $this->assertSame('800.00', $independent->fresh()->base_price);
        $this->assertSame(ProductStatus::Active, $independent->fresh()->status);
    }

    public function test_new_sale_conflict_blocks_entire_transaction(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $product = Product::factory()->create(['price' => 100, 'sale_price' => 90]);
        $unused = Product::factory()->create(['price' => 0]);
        $manifest = $this->manifest([['kind' => 'item', 'warehouse_id' => '1', 'model' => $product->model_number, 'selling_price' => 80]]);
        $sync = app(WarehouseSync::class);
        $preview = $sync->preview($manifest);
        try {
            $sync->apply($manifest, $preview['token']);
            $this->fail('Conflict should reject the batch.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('conflicts', $exception->getMessage());
        }
        $this->assertModelExists($unused);
        $this->assertSame('100.00', $product->fresh()->price);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'warehouse_sync_completed']);
    }

    public function test_later_reference_or_price_edit_invalidates_preview(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $product = Product::factory()->create(['price' => 0]);
        $manifest = $this->manifest([['kind' => 'item', 'warehouse_id' => '1', 'model' => $product->model_number, 'selling_price' => 0]]);
        $sync = app(WarehouseSync::class);
        $preview = $sync->preview($manifest);
        Package::factory()->create()->items()->create(['product_id' => $product->id, 'quantity' => 1]);
        try {
            $sync->apply($manifest, $preview['token']);
            $this->fail('Stale preview should reject.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('changed', $exception->getMessage());
        }
        $this->assertModelExists($product);
    }

    public function test_missing_priced_model_becomes_one_draft_and_duplicate_variants_are_not_merged(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Category::factory()->create(['slug' => 'other-equipment']);
        $manifest = $this->manifest([['kind' => 'item', 'warehouse_id' => '77', 'model' => 'NVR-8CH(2TB)(C)', 'selling_price' => '1350.25']]);
        $sync = app(WarehouseSync::class);
        $preview = $sync->preview($manifest);
        $sync->apply($manifest, $preview['token']);
        $this->assertDatabaseHas('products', ['sku' => 'WH-77', 'model_number' => 'NVR-8CH(2TB)(C)', 'status' => 'draft', 'price' => '1350.25', 'source' => 'warehouse_sync']);
        $sync->apply($manifest, $preview['token']);
        $this->assertSame(1, Product::query()->count());
    }

    public function test_cleanup_never_touches_manually_created_quote_products(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $manualQuote = Product::factory()->create(['price' => 0, 'status' => ProductStatus::Active]);
        $staleWarehouseQuote = Product::factory()->create(['price' => 0, 'source' => ProductSource::WarehouseImport]);
        $priced = Product::factory()->create(['price' => 100]);
        $manifest = $this->manifest([['kind' => 'item', 'warehouse_id' => '1', 'model' => $priced->model_number, 'selling_price' => 100]]);
        $sync = app(WarehouseSync::class);

        $preview = $sync->preview($manifest);
        $sync->apply($manifest, $preview['token']);

        $this->assertSame([$staleWarehouseQuote->id], array_column($preview['cleanup'], 'id'));
        $this->assertModelMissing($staleWarehouseQuote);
        $this->assertSame(ProductStatus::Active, $manualQuote->fresh()->status);
        $this->assertSame(ProductSource::Manual, $manualQuote->fresh()->source);
    }

    public function test_a_quote_product_matched_by_a_zero_price_row_is_kept(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $matched = Product::factory()->create(['price' => 0, 'status' => ProductStatus::Active, 'source' => ProductSource::WarehouseSync]);
        $manifest = $this->manifest([['kind' => 'item', 'warehouse_id' => '1', 'model' => $matched->model_number, 'selling_price' => 0]]);
        $sync = app(WarehouseSync::class);

        $preview = $sync->preview($manifest);
        $sync->apply($manifest, $preview['token']);

        $this->assertSame([], $preview['cleanup']);
        $this->assertSame(ProductStatus::Active, $matched->fresh()->status);
    }
}
