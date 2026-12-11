<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductSpec;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CatalogIndexMigrationTest extends TestCase
{
    use DatabaseTruncation;

    protected function beforeTruncatingDatabase(): void
    {
        RefreshDatabaseState::$migrated = false;
    }

    protected function tearDown(): void
    {
        RefreshDatabaseState::$migrated = false;

        parent::tearDown();
    }

    public function test_upgrade_can_resume_after_a_partial_index_installation(): void
    {
        $migration = $this->migration();
        $migration->down();
        Schema::table('products', function (Blueprint $table): void {
            $table->index(['category_id', 'status', 'created_at'], 'products_category_status_created_index')->online();
        });
        $product = Product::factory()->create();
        $specification = ProductSpec::factory()->for($product)->create();

        $migration->up();
        $migration->up();

        $this->assertTrue(Schema::hasIndex('products', ['category_id', 'status', 'created_at']));
        $this->assertTrue(Schema::hasIndex('product_specs', ['product_id', 'sort_order']));
        $this->assertModelExists($product);
        $this->assertModelExists($specification);
    }

    public function test_rollback_removes_only_the_added_indexes_and_preserves_catalog_data(): void
    {
        $product = Product::factory()->create();
        $specification = ProductSpec::factory()->for($product)->create();

        $this->migration()->down();

        $this->assertFalse(Schema::hasIndex('products', 'products_category_status_created_index'));
        $this->assertFalse(Schema::hasIndex('product_specs', 'product_specs_product_sort_index'));
        $this->assertTrue(Schema::hasIndex('products', ['slug'], 'unique'));
        $this->assertModelExists($product);
        $this->assertModelExists($specification);
    }

    private function migration(): Migration
    {
        return require database_path('migrations/2026_10_17_121826_add_catalog_lookup_indexes.php');
    }
}
