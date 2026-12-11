<?php

namespace Tests\Feature;

use App\Enums\ProductSource;
use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductSourceBackfillTest extends TestCase
{
    use RefreshDatabase;

    public function test_backfill_marks_only_warehouse_created_products_and_defaults_the_rest_to_manual(): void
    {
        $synced = Product::factory()->create(['sku' => 'WH-10']);
        $imported = Product::factory()->create(['sku' => 'IMPORTED']);
        $reconciled = Product::factory()->create(['sku' => 'ED-RECONCILED']);
        $manualRepriced = Product::factory()->create(['sku' => 'MANUAL-REPRICED']);
        $manual = Product::factory()->create(['sku' => 'MANUAL']);
        $this->audit('warehouse_item_imported', $imported, null);
        $this->audit('catalog_row_reconciled', $reconciled, null);
        $this->audit('warehouse_price_reconciled', $manualRepriced, ['id' => $manualRepriced->id, 'price' => '10.00']);
        $this->audit('warehouse_item_imported', $manualRepriced, ['id' => $manualRepriced->id]);

        $migration = $this->migration();
        $migration->down();
        $migration->up();

        $this->assertSame(ProductSource::WarehouseSync, $synced->fresh()->source);
        $this->assertSame(ProductSource::WarehouseImport, $imported->fresh()->source);
        $this->assertSame(ProductSource::CatalogReconcile, $reconciled->fresh()->source);
        $this->assertSame(ProductSource::Manual, $manualRepriced->fresh()->source);
        $this->assertSame(ProductSource::Manual, $manual->fresh()->source);
    }

    public function test_a_product_created_by_warehouse_sync_is_identified_by_its_creation_audit(): void
    {
        $product = Product::factory()->create(['sku' => 'CUSTOM-SKU']);
        $this->audit('warehouse_price_reconciled', $product, ['sku' => 'CUSTOM-SKU', 'price' => null]);

        $migration = $this->migration();
        $migration->down();
        $migration->up();

        $this->assertSame(ProductSource::WarehouseSync, $product->fresh()->source);
    }

    /** @param array<string, mixed>|null $oldValues */
    private function audit(string $action, Product $product, ?array $oldValues): void
    {
        DB::table('audit_logs')->insert([
            'action' => $action, 'entity_type' => Product::class, 'entity_id' => $product->id,
            'old_values' => $oldValues === null ? null : json_encode($oldValues),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function migration(): Migration
    {
        return require database_path('migrations/2026_12_10_235844_add_source_to_products_table.php');
    }
}
