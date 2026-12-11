<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProductBrandMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_canonical_brand_spelling_wins_over_existing_case_variants(): void
    {
        Product::factory()->create(['brand' => 'hIKVISION']);

        Schema::rename('product_brands', 'product_brands_before_upgrade');
        Schema::table('product_brands_before_upgrade', function (Blueprint $table): void {
            $table->renameIndex('product_brands_name_unique', 'product_brands_before_upgrade_name_unique');
        });

        $migration = require database_path('migrations/2026_09_29_165640_create_product_brands_table.php');
        $migration->up();

        $this->assertDatabaseHas('product_brands', ['name' => 'Hikvision']);
        $this->assertDatabaseMissing('product_brands', ['name' => 'hIKVISION']);
    }
}
