<?php

namespace Tests\Feature;

use App\Enums\ProductSource;
use App\Enums\ProductStatus;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Package;
use App\Models\Product;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\WarehouseCatalogImport;
use Generator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class WarehouseCatalogImportTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A negative count is procurement demand for open orders. The warehouse file
     * counts physical units, so importing it must keep the units already owed to
     * open orders reserved instead of replacing the count outright.
     */
    public function test_stock_import_keeps_units_reserved_for_open_orders(): void
    {
        $product = Product::factory()->create(['model_number' => 'DS-CAMERA(4mm)', 'stock_quantity' => 0]);
        $order = Order::factory()->paid()->create();
        OrderItem::factory()->for($order)->create([
            'orderable_type' => Product::class, 'orderable_id' => $product->id,
            'quantity' => 3, 'inventory_snapshot' => [$product->id => 3],
        ]);
        $inventory = $this->app->make(InventoryService::class);
        $inventory->decrementForOrder($order->load('items'));
        $this->assertSame(-3, $product->fresh()->stock_quantity);

        $this->apply($this->manifest([$this->row(['total' => 10, 'administration' => 4, 'warehouse' => 6])]));

        $this->assertSame(7, $product->fresh()->stock_quantity);

        $inventory->restoreForOrder($order->fresh('items'));

        $this->assertSame(10, $product->fresh()->stock_quantity);
    }

    public function test_stock_import_counts_units_owed_by_open_package_orders(): void
    {
        $product = Product::factory()->create(['model_number' => 'DS-CAMERA(4mm)', 'stock_quantity' => 5]);
        $package = Package::factory()->create();
        $package->items()->create(['product_id' => $product->id, 'quantity' => 2]);
        OrderItem::factory()->for(Order::factory()->paid())->create([
            'orderable_type' => Package::class, 'orderable_id' => $package->id,
            'quantity' => 1, 'inventory_snapshot' => [$product->id => 2],
        ]);
        OrderItem::factory()->for(Order::factory()->delivered())->create([
            'orderable_type' => Package::class, 'orderable_id' => $package->id,
            'quantity' => 1, 'inventory_snapshot' => [$product->id => 2],
        ]);

        $this->apply($this->manifest([$this->row(['total' => 10, 'administration' => 4, 'warehouse' => 6])]));

        $this->assertSame(8, $product->fresh()->stock_quantity);
    }

    #[DataProvider('sameModelSpellings')]
    public function test_matching_treats_inner_spacing_and_invisible_marks_as_the_same_model(string $item): void
    {
        $product = Product::factory()->create(['sku' => 'EXISTING-SKU', 'model_number' => 'DS-2CD1043G0-I', 'stock_quantity' => 20]);

        $preview = $this->importer()->preview($this->manifest([$this->row(['item' => $item])]));

        $this->assertSame('update', $preview['rows'][0]['action']);
        $this->assertSame($product->id, $preview['rows'][0]['target_id']);
    }

    /** @return Generator<string, array{string}> */
    public static function sameModelSpellings(): Generator
    {
        yield 'inner space' => ['DS-2CD 1043G0-I'];
        yield 'right-to-left mark from an Arabic spreadsheet' => ["\u{200F}DS-2CD1043G0-I"];
        yield 'full-width characters' => ['ＤＳ-2CD1043G0-I'];
    }

    public function test_preview_excludes_rma_and_totals_without_writing_records(): void
    {
        $manifest = $this->manifest([
            $this->row(['total' => 6, 'administration' => 2, 'warehouse' => 3, 'rma' => 1]),
            $this->row(['source_row' => 3, 'item' => null, 'warehouse_id' => null, 'total' => 6, 'administration' => 2, 'warehouse' => 3, 'rma' => 1]),
        ]);

        $preview = $this->importer()->preview($manifest);

        $this->assertSame(5, $preview['stock_total']);
        $this->assertSame(['create', 'skip_total'], array_column($preview['rows'], 'action'));
        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_import_creates_a_researched_draft_with_unique_slug_and_persistent_photo(): void
    {
        Storage::fake('s3');
        $category = Category::factory()->create(['slug' => 'bullet-cameras']);
        Product::factory()->create(['slug' => 'wh-6']);
        $photo = UploadedFile::fake()->image('camera.png');
        $manifest = $this->manifest([$this->row(['listing' => [
            'name_en' => 'Verified camera', 'name_ar' => 'كاميرا موثقة',
            'description_en' => 'Manufacturer-verified camera.', 'description_ar' => 'كاميرا موثقة من الشركة المصنعة.',
            'brand' => 'Hikvision', 'category_slug' => $category->slug,
            'source_urls' => ['https://www.hikvision.com/en/products/verified-camera/'],
            'specs' => [['key' => 'Resolution', 'value_en' => '4 MP', 'value_ar' => '4 ميجابيكسل']],
            'image_path' => $photo->getPathname(), 'image_sha256' => hash_file('sha256', $photo->getPathname()),
        ]])]);
        $this->actingAs(User::factory()->admin()->create());

        $this->apply($manifest);

        $product = Product::query()->where('sku', 'WH-6')->firstOrFail();
        $this->assertSame(ProductStatus::Draft, $product->status);
        $this->assertSame(ProductSource::WarehouseImport, $product->source);
        $this->assertSame('1000.00', $product->price);
        $this->assertNull($product->sale_price);
        $this->assertSame('wh-6-2', $product->slug);
        $this->assertSame('Hikvision', $product->brand);
        $this->assertSame($category->id, $product->category_id);
        $this->assertSame('كاميرا موثقة', $product->name_ar);
        $this->assertDatabaseHas('product_specs', ['product_id' => $product->id, 'spec_key' => 'Resolution', 'spec_value_en' => '4 MP']);
        Storage::disk('s3')->assertExists($product->images()->firstOrFail()->getAttribute('storage_key'));
        $this->get(route('shop'))->assertDontSee('Verified camera');
        $this->get(route('products.show', $product))->assertNotFound();
        $this->assertDatabaseHas('audit_logs', ['action' => 'warehouse_import_applied', 'user_id' => auth()->id()]);
    }

    public function test_matching_ignores_case_and_outer_spaces_and_preserves_existing_details_and_packages(): void
    {
        $product = Product::factory()->create([
            'sku' => 'EXISTING-SKU', 'model_number' => ' DS-CAMERA(4mm)(C) ',
            'price' => '2500.00', 'sale_price' => '2200.00', 'stock_quantity' => 20,
        ]);
        $package = Package::factory()->create(['base_price' => '9000.00', 'use_component_pricing' => false]);
        $package->items()->create(['product_id' => $product->id, 'quantity' => 2]);
        $before = $product->fresh()->getAttributes();
        $manifest = $this->manifest([$this->row(['item' => 'ds-camera(4MM)(c)'])]);

        $this->apply($manifest);

        $product->refresh();
        $after = $product->getAttributes();
        unset($before['stock_quantity'], $before['updated_at'], $after['stock_quantity'], $after['updated_at']);
        $this->assertSame($before, $after);
        $this->assertSame(3, $product->stock_quantity);
        $this->assertSame('9000.00', $package->fresh()->base_price);
        $this->assertSame($product->id, $package->items()->firstOrFail()->product_id);
        $this->assertDatabaseCount('products', 1);
    }

    public function test_photo_uploads_can_be_explicitly_deferred_without_claiming_they_were_stored(): void
    {
        Storage::fake('s3');
        $photo = UploadedFile::fake()->image('camera.png');
        $manifest = $this->manifest([$this->row(['listing' => [
            'image_path' => $photo->getPathname(), 'image_sha256' => hash_file('sha256', $photo->getPathname()),
        ]])]);
        $preview = $this->importer()->preview($manifest);

        $result = $this->importer()->apply($manifest, $preview['token'], deferImages: true);

        $product = Product::query()->where('sku', 'WH-6')->firstOrFail();
        $this->assertSame(ProductStatus::Draft, $product->status);
        $this->assertDatabaseCount('product_images', 0);
        $this->assertSame([], Storage::disk('s3')->allFiles());
        $this->assertSame($product->id, $result['deferred_images'][0]['product_id']);
        $this->assertSame(hash_file('sha256', $photo->getPathname()), $result['deferred_images'][0]['image_sha256']);
        $audit = AuditLog::query()->where('action', 'warehouse_item_imported')->firstOrFail();
        $this->assertTrue($audit->getAttribute('new_values')['image_upload_deferred']);
        $this->get(route('admin.products.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.products.index', ['status' => 'draft']))->assertOk()->assertSee('WH-6');
    }

    public function test_lens_and_revision_variants_are_not_merged(): void
    {
        Product::factory()->create(['model_number' => 'DS-CAMERA(2.8mm)(C)']);
        $manifest = $this->manifest([
            $this->row(['item' => 'DS-CAMERA(4mm)(C)']),
            $this->row(['source_row' => 3, 'warehouse_id' => 7, 'item' => 'DS-CAMERA(4mm)(D)']),
        ]);

        $this->apply($manifest);

        $this->assertDatabaseCount('products', 3);
        $this->assertDatabaseHas('products', ['sku' => 'WH-6', 'model_number' => 'DS-CAMERA(4mm)(C)']);
        $this->assertDatabaseHas('products', ['sku' => 'WH-7', 'model_number' => 'DS-CAMERA(4mm)(D)']);
    }

    public function test_ambiguous_matches_block_the_entire_batch(): void
    {
        Product::factory()->count(2)->create(['model_number' => 'DS-CAMERA(4mm)', 'stock_quantity' => 10]);
        $manifest = $this->manifest([$this->row()]);
        $preview = $this->importer()->preview($manifest);
        $this->assertSame('conflict', $preview['rows'][0]['action']);

        try {
            $this->importer()->apply($manifest, $preview['token']);
            $this->fail('A conflicting import must fail.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('conflicts', $exception->getMessage());
        }

        $this->assertSame([10, 10], Product::query()->pluck('stock_quantity')->all());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_reused_warehouse_sku_cannot_reset_a_different_model(): void
    {
        Product::factory()->create(['sku' => 'WH-6', 'model_number' => 'OTHER-MODEL', 'stock_quantity' => 10]);

        $preview = $this->importer()->preview($this->manifest([$this->row()]));

        $this->assertSame('conflict', $preview['rows'][0]['action']);
        $this->assertStringContainsString('different model', $preview['rows'][0]['reason']);
    }

    public function test_stale_preview_does_not_overwrite_a_later_stock_edit(): void
    {
        $product = Product::factory()->create(['model_number' => 'DS-CAMERA(4mm)', 'stock_quantity' => 10]);
        $manifest = $this->manifest([$this->row()]);
        $preview = $this->importer()->preview($manifest);
        $product->update(['stock_quantity' => 8]);

        try {
            $this->importer()->apply($manifest, $preview['token']);
            $this->fail('A stale preview must fail.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('changed', $exception->getMessage());
        }

        $this->assertSame(8, $product->fresh()->stock_quantity);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_replaying_the_source_batch_preserves_later_price_and_stock_edits(): void
    {
        $manifest = $this->manifest([$this->row()]);
        $this->apply($manifest);
        $product = Product::query()->where('sku', 'WH-6')->firstOrFail();
        $product->update(['stock_quantity' => 1, 'price' => '1750.00', 'status' => ProductStatus::Active]);

        $result = $this->importer()->apply($manifest, 'old-token');

        $this->assertTrue($result['already_applied']);
        $this->assertSame(1, $product->fresh()->stock_quantity);
        $this->assertSame('1750.00', $product->fresh()->price);
        $this->assertSame(ProductStatus::Active, $product->fresh()->status);
        $this->assertDatabaseCount('products', 1);
        $this->assertSame(1, AuditLog::query()->where('action', 'warehouse_import_applied')->count());
    }

    public function test_failure_rolls_back_records_and_removes_uploaded_images(): void
    {
        Storage::fake('s3');
        $photo = UploadedFile::fake()->image('camera.png');
        $manifest = $this->manifest([
            $this->row(['listing' => ['image_path' => $photo->getPathname(), 'image_sha256' => hash_file('sha256', $photo->getPathname())]]),
            $this->row(['source_row' => 3, 'warehouse_id' => 7, 'item' => 'ANOTHER-MODEL']),
        ]);
        Event::listen('eloquent.created: '.Product::class, function (Product $product): void {
            if ($product->sku === 'WH-7') {
                throw new RuntimeException('Simulated persistence failure');
            }
        });

        try {
            $this->apply($manifest);
            $this->fail('The persistence failure must abort the batch.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated persistence failure', $exception->getMessage());
        }

        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('product_images', 0);
        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertSame([], Storage::disk('s3')->allFiles());
    }

    public function test_invalid_location_totals_are_rejected_before_any_writes(): void
    {
        $manifest = $this->manifest([$this->row(['total' => 99])]);

        $this->expectException(ValidationException::class);
        try {
            $this->importer()->preview($manifest);
        } finally {
            $this->assertDatabaseCount('products', 0);
            $this->assertDatabaseCount('audit_logs', 0);
        }
    }

    public function test_duplicate_source_models_are_reported_as_conflicts(): void
    {
        $manifest = $this->manifest([$this->row(), $this->row(['source_row' => 3, 'warehouse_id' => 7, 'item' => ' ds-camera(4MM) '])]);

        $preview = $this->importer()->preview($manifest);

        $this->assertSame('conflict', $preview['rows'][1]['action']);
        $this->assertDatabaseCount('products', 0);
    }

    public function test_an_empty_item_with_an_id_is_not_silently_treated_as_a_total(): void
    {
        $manifest = $this->manifest([$this->row(['item' => null])]);

        $this->expectException(ValidationException::class);
        $this->importer()->preview($manifest);
    }

    public function test_changed_prepared_images_are_rejected_before_upload(): void
    {
        Storage::fake('s3');
        $photo = UploadedFile::fake()->image('camera.png');
        $manifest = $this->manifest([$this->row(['listing' => [
            'image_path' => $photo->getPathname(), 'image_sha256' => str_repeat('b', 64),
        ]])]);

        $this->expectException(ValidationException::class);
        try {
            $this->apply($manifest);
        } finally {
            $this->assertDatabaseCount('products', 0);
            $this->assertSame([], Storage::disk('s3')->allFiles());
        }
    }

    public function test_command_defaults_to_preview_and_requires_an_admin_for_apply(): void
    {
        $manifest = $this->manifest([$this->row()]);
        $path = tempnam(sys_get_temp_dir(), 'warehouse-manifest-');
        file_put_contents($path, json_encode($manifest, JSON_THROW_ON_ERROR));
        $customer = User::factory()->create();

        try {
            $this->artisan('catalog:import', ['manifest' => $path])->expectsOutput('Preview only. No database or image changes were made.')->assertSuccessful();
            $this->artisan('catalog:import', ['manifest' => $path, '--apply' => true, '--actor' => $customer->id, '--expect' => 'token'])->assertFailed();
            $this->assertDatabaseCount('products', 0);
            $admin = User::factory()->admin()->create();
            $preview = $this->importer()->preview($manifest);
            $this->artisan('catalog:import', ['manifest' => $path, '--apply' => true, '--actor' => $admin->id, '--expect' => $preview['token']])->assertSuccessful();
            $this->assertDatabaseHas('products', ['sku' => 'WH-6', 'status' => 'draft', 'price' => '1000.00']);
        } finally {
            unlink($path);
        }
    }

    /** @param array<string, mixed> $overrides @return array<string, mixed> */
    private function row(array $overrides = []): array
    {
        return array_replace([
            'source_row' => 2, 'warehouse_id' => 6, 'item' => 'DS-CAMERA(4mm)',
            'total' => 3, 'administration' => 1, 'warehouse' => 2, 'rma' => 0,
        ], $overrides);
    }

    /** @param array<int, array<string, mixed>> $rows @return array<string, mixed> */
    private function manifest(array $rows): array
    {
        return ['source_sha256' => str_repeat('a', 64), 'source_name' => 'warehouseStocks.xlsx', 'rows' => $rows];
    }

    /** @param array<string, mixed> $manifest */
    private function apply(array $manifest): void
    {
        $import = $this->importer();
        $preview = $import->preview($manifest);
        $import->apply($manifest, $preview['token']);
    }

    private function importer(): WarehouseCatalogImport
    {
        return $this->app->make(WarehouseCatalogImport::class);
    }
}
