<?php

namespace Tests\Feature;

use App\Enums\ProductSource;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Package;
use App\Models\Product;
use App\Models\User;
use App\Services\CatalogReconcile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\TestCase;

class CatalogReconcileTest extends TestCase
{
    use RefreshDatabase;

    public function test_preview_skips_headers_totals_and_keeps_complete_model_variants(): void
    {
        Category::factory()->create(['slug' => 'cameras']);
        Product::factory()->create(['model_number' => 'DS-CAMERA(2.8mm)(C)']);
        $manifest = $this->manifest([
            ['kind' => 'header', 'source_row' => 'header'], $this->row(['selling_price' => '12.345']),
            $this->row(['source_row' => 'pdf-2', 'model' => 'DS-CAMERA(4mm)(D)']),
            ['kind' => 'total', 'source_row' => 'total'],
        ]);
        $preview = app(CatalogReconcile::class)->preview($manifest);
        $this->assertSame(['skip', 'create', 'create', 'skip'], array_column($preview['rows'], 'action'));
        $this->assertSame('12.35', $preview['rows'][1]['price']);
        $this->assertStringStartsWith('ED-', $preview['rows'][1]['sku']);
        $this->assertSame('ED-'.strtoupper(substr(hash('sha256', 'ds-camera(4mm)(d)'), 0, 20)), $preview['rows'][2]['sku']);
        $this->assertNotSame($preview['rows'][1]['sku'], $preview['rows'][2]['sku']);
        $this->assertDatabaseCount('products', 1);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_staging_creates_missing_drafts_with_selling_price_and_stock_excluding_rma(): void
    {
        $manifest = $this->manifest([$this->row(['administration' => 2, 'warehouse' => 3, 'rma' => 9, 'selling_price' => '123.45'])]);
        $this->apply($manifest);
        $product = Product::query()->firstOrFail();
        $this->assertSame('123.45', $product->price);
        $this->assertSame(5, $product->stock_quantity);
        $this->assertSame(ProductSource::CatalogReconcile, $product->source);
        $this->assertNull($product->sale_price);
        $this->assertSame(ProductStatus::Draft, $product->status);
        $this->assertSame('Camera', $product->name_en);
        $this->assertSame('كاميرا', $product->name_ar);
        $this->get(route('products.show', $product))->assertNotFound();
    }

    public function test_existing_prices_sales_stock_photos_and_fixed_packages_are_preserved_when_not_explicitly_repriced(): void
    {
        $category = Category::factory()->create(['slug' => 'cameras']);
        $product = Product::factory()->for($category)->create(['model_number' => ' DS-CAMERA (4mm) (C) ', 'price' => '199.99', 'sale_price' => '150.01', 'stock_quantity' => null]);
        $image = $product->images()->create(['path' => 'original.jpg', 'sort_order' => 0]);
        $package = Package::factory()->create(['base_price' => '5555.55', 'use_component_pricing' => false]);
        $package->items()->create(['product_id' => $product->id, 'quantity' => 4]);
        $before = $product->fresh()->getAttributes();
        $row = $this->row(['model' => 'ds-camera(4MM)(c)']);
        unset($row['selling_price']);
        $this->apply($this->manifest([$row]));
        $product->refresh();
        foreach (['price', 'sale_price', 'stock_quantity', 'name_en', 'name_ar', 'description_en', 'description_ar', 'status', 'slug'] as $attribute) {
            $this->assertSame($before[$attribute], $product->getAttributes()[$attribute]);
        }
        $this->assertSame($image->id, $product->images()->firstOrFail()->id);
        $this->assertSame('5555.55', $package->fresh()->displayPrice());
        $this->assertDatabaseCount('products', 1);
    }

    public function test_zero_price_is_quote_and_publication_requires_staged_photos(): void
    {
        $manifest = $this->manifest([$this->row(['selling_price' => '0', 'listing' => ['name_en' => 'Camera', 'name_ar' => 'كاميرا', 'specs' => [['key' => 'Lens', 'value_en' => '4 mm revision C', 'value_ar' => 'عدسة ٤ مم مراجعة C']]]])]);
        $this->apply($manifest);
        $product = Product::query()->firstOrFail();
        $this->assertTrue($product->requiresQuote());
        $this->assertSame('conflict', app(CatalogReconcile::class)->preview($manifest, true)['rows'][0]['action']);
        $product->images()->create(['path' => 'ready.jpg', 'sort_order' => 0]);
        $this->apply($manifest, true);
        $this->assertSame(ProductStatus::Active, $product->fresh()->status);
        $this->get(route('products.show', $product))->assertNotFound();
        $this->withSession(['locale' => 'ar'])->get(route('products.show', $product))->assertNotFound();
    }

    public function test_duplicate_and_ambiguous_matches_block_the_entire_batch(): void
    {
        Product::factory()->count(2)->create(['model_number' => 'DS-CAMERA(4mm)(C)']);
        $manifest = $this->manifest([$this->row(), $this->row(['source_row' => 'pdf-2'])]);
        $preview = app(CatalogReconcile::class)->preview($manifest);
        $this->assertSame(['conflict', 'conflict'], array_column($preview['rows'], 'action'));
        $this->expectException(RuntimeException::class);
        try {
            app(CatalogReconcile::class)->apply($manifest, $preview['token']);
        } finally {
            $this->assertDatabaseCount('audit_logs', 0);
        }
    }

    public function test_reviewed_targets_keep_distinct_skus_with_the_same_model_separate(): void
    {
        Category::factory()->create(['slug' => 'cameras']);
        $one = Product::factory()->create(['sku' => 'SCREEN-ONE', 'model_number' => 'DS-CAMERA(4mm)(C)']);
        $two = Product::factory()->create(['sku' => 'SCREEN-TWO', 'model_number' => 'DS-CAMERA(4mm)(C)']);
        $manifest = $this->manifest([
            $this->row(['sku' => $one->sku, 'target_id' => $one->id, 'selling_price' => '100']),
            $this->row(['source_row' => 'old-2', 'sku' => $two->sku, 'target_id' => $two->id, 'selling_price' => '200']),
        ]);
        $this->apply($manifest);
        $this->assertSame('100.00', $one->fresh()->price);
        $this->assertSame('200.00', $two->fresh()->price);
        $this->assertDatabaseCount('products', 2);
        $manifest['source_sha256'] = str_repeat('b', 64);
        $manifest['rows'][0]['target_id'] = $two->id;
        $this->assertSame('conflict', app(CatalogReconcile::class)->preview($manifest)['rows'][0]['action']);
    }

    public function test_stale_previews_reject_later_admin_edits(): void
    {
        $product = Product::factory()->create(['model_number' => 'DS-CAMERA(4mm)(C)']);
        $manifest = $this->manifest([$this->row()]);
        $preview = app(CatalogReconcile::class)->preview($manifest);
        $product->update(['price' => '777.77']);
        $this->expectExceptionMessage('changed');
        try {
            app(CatalogReconcile::class)->apply($manifest, $preview['token']);
        } finally {
            $this->assertSame('777.77', $product->fresh()->price);
            $this->assertDatabaseCount('audit_logs', 0);
        }
    }

    public function test_replay_and_publication_preserve_edits_made_after_staging(): void
    {
        $manifest = $this->manifest([$this->row()]);
        $this->apply($manifest);
        $product = Product::query()->firstOrFail();
        $product->images()->create(['path' => 'ready.jpg', 'sort_order' => 0]);
        $product->update(['price' => '888.88', 'stock_quantity' => 19]);
        $this->assertTrue(app(CatalogReconcile::class)->apply($manifest, 'old-token')['already_applied']);
        $this->assertSame('888.88', $product->fresh()->price);
        $this->assertSame(19, $product->fresh()->stock_quantity);
        $preview = app(CatalogReconcile::class)->preview($manifest, true);
        $this->assertSame('conflict', $preview['rows'][0]['action']);
        $this->assertStringContainsString('admin edited', $preview['rows'][0]['reason']);
    }

    public function test_persistence_failure_rolls_back_products_categories_and_audits(): void
    {
        $manifest = $this->manifest([$this->row(), $this->row(['source_row' => 'pdf-2', 'model' => 'FAIL-MODEL'])]);
        Event::listen('eloquent.created: '.Product::class, function (Product $product): void {
            if ($product->model_number === 'FAIL-MODEL') {
                throw new RuntimeException('Simulated persistence failure');
            }
        });
        $this->expectExceptionMessage('Simulated persistence failure');
        try {
            $this->apply($manifest);
        } finally {
            $this->assertDatabaseCount('products', 0);
            $this->assertDatabaseCount('categories', 0);
            $this->assertDatabaseCount('audit_logs', 0);
        }
    }

    public function test_existing_sale_price_conflicts_require_review_rather_than_silent_discount_changes(): void
    {
        Product::factory()->create(['model_number' => 'DS-CAMERA(4mm)(C)', 'price' => '100.00', 'sale_price' => '90.00']);
        $preview = app(CatalogReconcile::class)->preview($this->manifest([$this->row(['selling_price' => '80'])]));
        $this->assertSame('conflict', $preview['rows'][0]['action']);
        $this->assertDatabaseHas('products', ['sale_price' => '90.00']);
    }

    public function test_command_requires_an_admin_and_a_preview_token_to_apply(): void
    {
        $manifest = $this->manifest([$this->row()]);
        $path = tempnam(sys_get_temp_dir(), 'catalog-reconcile-');
        file_put_contents($path, json_encode($manifest, JSON_THROW_ON_ERROR));
        try {
            $this->artisan('catalog:reconcile', ['manifest' => $path])->expectsOutput('Preview only. No database or image changes were made.')->assertSuccessful();
            $this->artisan('catalog:reconcile', ['manifest' => $path, '--apply' => true, '--actor' => User::factory()->create()->id, '--expect' => 'token'])->assertFailed();
            $this->assertDatabaseCount('products', 0);
            $admin = User::factory()->admin()->create();
            $token = app(CatalogReconcile::class)->preview($manifest)['token'];
            $this->artisan('catalog:reconcile', ['manifest' => $path, '--apply' => true, '--actor' => $admin->id, '--expect' => $token])->assertSuccessful();
            $this->assertDatabaseHas('audit_logs', ['action' => 'catalog_reconcile_completed', 'user_id' => $admin->id]);
        } finally {
            unlink($path);
        }
    }

    /** @param array<string, mixed> $changes @return array<string, mixed> */
    private function row(array $changes = []): array
    {
        return array_replace([
            'source_row' => 'pdf-1', 'kind' => 'item', 'model' => 'DS-CAMERA(4mm)(C)', 'selling_price' => '100.00',
            'administration' => 1, 'warehouse' => 2, 'rma' => 0, 'category_slug' => 'cameras',
            'listing' => ['name_en' => 'Camera', 'name_ar' => 'كاميرا'],
        ], $changes);
    }

    /** @param array<int, array<string, mixed>> $rows @return array<string, mixed> */
    private function manifest(array $rows): array
    {
        return ['source_sha256' => str_repeat('a', 64), 'source_name' => 'prices.pdf', 'rows' => $rows,
            'categories' => [['slug' => 'cameras', 'name_en' => 'Cameras', 'name_ar' => 'كاميرات']]];
    }

    /** @param array<string, mixed> $manifest */
    private function apply(array $manifest, bool $publish = false): void
    {
        $reconcile = app(CatalogReconcile::class);
        $preview = $reconcile->preview($manifest, $publish);
        $reconcile->apply($manifest, $preview['token'], $publish);
    }
}
