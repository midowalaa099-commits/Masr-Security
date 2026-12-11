<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Package;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\CatalogReconcile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class CatalogKitTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_component_kit_uses_exact_totals_and_preserves_existing_package_configuration(): void
    {
        $manifest = $this->kitManifest();
        $existing = Package::factory()->create(['base_price' => '4321.12', 'use_component_pricing' => false]);
        $this->publish($manifest);
        $kit = Package::query()->where('slug', 'complete-kit')->firstOrFail();
        $this->assertSame('1080.80', $kit->displayPrice());
        $this->assertSame('0.00', $kit->discount_amount);
        $this->assertTrue($kit->useComponentPricing());
        $this->assertSame(7, $kit->items()->count());
        $this->assertSame('4321.12', $existing->fresh()->displayPrice());
        Product::query()->where('sku', 'KIT-CABLE')->firstOrFail()->update(['price' => '0.00']);
        $this->assertTrue($kit->fresh()->requiresQuote());
        $this->assertSame('0.00', $kit->fresh()->displayPrice());
    }

    public function test_unverified_accessory_makes_the_entire_published_kit_quote_only(): void
    {
        Storage::fake('s3');
        $manifest = $this->kitManifest();
        Product::query()->where('sku', 'KIT-CAMERA_BULLET')->firstOrFail()->images()->firstOrFail()->update(['path' => ProductImage::REFERENCE_PATH, 'storage_key' => 'supabase/products/reference.jpg']);
        $manifest['kits'][0]['components'][5]['compatible'] = false;
        $manifest['kits'][0]['components'][5]['source_urls'] = [];
        $this->publish($manifest);
        $kit = Package::query()->where('slug', 'complete-kit')->firstOrFail();
        $this->assertTrue($kit->requiresQuote());
        $this->assertSame('0.00', $kit->displayPrice());
        $this->get(route('packages.show', $kit))->assertNotFound();
        $this->get(route('packages.index'))->assertOk()->assertDontSee($kit->name_en);
    }

    public function test_incomplete_recorder_capacity_rolls_back_publication_and_package_creation(): void
    {
        $manifest = $this->kitManifest();
        $manifest['kits'][0]['camera_count'] = 8;
        $this->stage($manifest);
        $this->expectException(RuntimeException::class);
        try {
            $service = app(CatalogReconcile::class);
            $preview = $service->preview($manifest, true);
            $service->apply($manifest, $preview['token'], true);
        } finally {
            $this->assertDatabaseCount('packages', 0);
            $this->assertDatabaseMissing('audit_logs', ['action' => 'catalog_kit_published']);
        }
    }

    public function test_duplicate_component_skus_cannot_create_an_incomplete_package(): void
    {
        $manifest = $this->kitManifest();
        $manifest['kits'][0]['components'][1]['sku'] = $manifest['kits'][0]['components'][0]['sku'];
        $this->stage($manifest);
        $this->expectExceptionMessage('duplicate component SKUs');
        try {
            $service = app(CatalogReconcile::class);
            $service->apply($manifest, $service->preview($manifest, true)['token'], true);
        } finally {
            $this->assertDatabaseCount('packages', 0);
        }
    }

    /** @return array<string, mixed> */
    private function kitManifest(): array
    {
        Category::factory()->create(['slug' => 'equipment']);
        $roles = ['camera_bullet', 'camera_dome', 'recorder', 'storage', 'power', 'cable', 'connector'];
        $prices = ['100.01', '110.02', '200.03', '300.04', '50.05', '70.06', '5.07'];
        $quantities = [2, 2, 1, 1, 1, 1, 8];
        $rows = [];
        $components = [];
        foreach ($roles as $index => $role) {
            $sku = 'KIT-'.strtoupper($role);
            $product = Product::factory()->create(['sku' => $sku, 'model_number' => $sku, 'price' => $prices[$index], 'sale_price' => null]);
            $product->images()->create(['path' => "{$sku}.jpg", 'sort_order' => 0]);
            $rows[] = ['source_row' => 'kit-'.$index, 'kind' => 'item', 'model' => $sku, 'sku' => $sku, 'category_slug' => 'equipment', 'administration' => 0, 'warehouse' => 0, 'rma' => 0];
            $components[] = ['sku' => $sku, 'role' => $role, 'quantity' => $quantities[$index], 'compatible' => true, 'source_urls' => ['https://manufacturer.example/datasheet']];
        }

        return ['source_name' => 'prices.pdf', 'source_sha256' => str_repeat('a', 64), 'rows' => $rows,
            'kits' => [['slug' => 'complete-kit', 'name_en' => 'Complete kit', 'name_ar' => 'طقم متكامل', 'description_en' => 'Hardware only; installation excluded.', 'description_ar' => 'أجهزة فقط دون تركيب.', 'camera_count' => 4, 'recorder_channels' => 4, 'storage_tb' => 1, 'technology' => 'analog', 'components' => $components]]];
    }

    /** @param array<string, mixed> $manifest */
    private function stage(array $manifest): void
    {
        $service = app(CatalogReconcile::class);
        $preview = $service->preview($manifest);
        $service->apply($manifest, $preview['token']);
    }

    /** @param array<string, mixed> $manifest */
    private function publish(array $manifest): void
    {
        $this->stage($manifest);
        $service = app(CatalogReconcile::class);
        $preview = $service->preview($manifest, true);
        $service->apply($manifest, $preview['token'], true);
    }
}
