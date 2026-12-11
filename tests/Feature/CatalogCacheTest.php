<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductBrand;
use App\Models\User;
use App\Services\CatalogMetadata;
use App\Services\DashboardSummary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class CatalogCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_cached_dashboard_renders_without_serializing_eloquent_objects(): void
    {
        config()->set('cache.default', 'database');
        $order = Order::factory()->create(['total' => '125.00', 'status' => OrderStatus::Pending]);
        $this->actingAs(User::factory()->admin()->create());
        $this->get(route('admin.dashboard'))->assertOk()->assertSee($order->order_number);
        $this->get(route('admin.dashboard'))->assertOk()->assertSee($order->order_number);
        $order->update(['status' => OrderStatus::Cancelled]);
        $this->assertFalse(Cache::has('admin.dashboard.v1'));
        $this->assertSame(0.0, app(DashboardSummary::class)->get()['revenue']);
    }

    public function test_catalogue_metadata_and_dashboard_invalidate_on_product_category_brand_and_photo_changes(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->for($category)->create(['stock_quantity' => 0]);
        $metadata = app(CatalogMetadata::class);
        $metadata->homeCategories();
        app(DashboardSummary::class)->get();
        $this->assertTrue(Cache::has('catalog.home-categories.v1'));
        foreach ([['price' => '12.34'], ['status' => ProductStatus::Draft], ['category_id' => null]] as $change) {
            $product->update($change);
            $this->assertFalse(Cache::has('catalog.home-categories.v1'));
            $this->assertFalse(Cache::has('admin.dashboard.v1'));
            $metadata->homeCategories();
            app(DashboardSummary::class)->get();
        }
        $product->images()->create(['path' => 'new.jpg', 'sort_order' => 0]);
        $this->assertFalse(Cache::has('catalog.home-categories.v1'));
        $this->assertFalse(Cache::has('admin.dashboard.v1'));
        $metadata->brands();
        $brand = ProductBrand::create(['name' => 'New Brand']);
        $this->assertTrue($metadata->brands()->contains('name', $brand->name));
        $metadata->homeCategories();
        $category->update(['name_en' => 'New category']);
        $this->assertTrue($metadata->homeCategories()->contains('name_en', 'New category'));
    }

    public function test_bulk_transactions_invalidate_caches_once_after_commit_and_rollbacks_do_not_leave_pending_state(): void
    {
        config()->set('cache.default', 'database');
        $products = Product::factory()->count(20)->create(['price' => '100.00', 'sale_price' => null]);
        $keys = ['storefront.categories.v1', 'catalog.brands.v1', 'catalog.home-categories.v1', 'admin.dashboard.v1'];
        foreach ($keys as $key) {
            Cache::put($key, 'original', 300);
        }
        try {
            DB::transaction(function () use ($products): void {
                $products->first()->update(['price' => '200.00']);
                throw new RuntimeException('Rollback');
            });
        } catch (RuntimeException $exception) {
            $this->assertSame('Rollback', $exception->getMessage());
        }
        $this->assertSame('100.00', $products->first()->fresh()->price);
        $this->assertSame('original', Cache::get('admin.dashboard.v1'));
        DB::flushQueryLog();
        DB::enableQueryLog();
        DB::transaction(function () use ($products, $keys): void {
            foreach ($products as $product) {
                $product->update(['price' => '300.00']);
            }
            foreach ($keys as $key) {
                $this->assertSame('original', Cache::get($key));
            }
        });
        $queries = DB::getQueryLog();
        DB::disableQueryLog();
        $deletes = array_filter($queries, fn (array $query): bool => str_starts_with($query['query'], 'delete from "cache"'));
        $this->assertCount(4, $deletes);
        foreach ($keys as $key) {
            $this->assertFalse(Cache::has($key));
        }
    }

    public function test_listing_cards_load_only_primary_images_but_product_details_retain_the_gallery(): void
    {
        $products = Product::factory()->count(3)->create();
        foreach ($products as $product) {
            for ($index = 0; $index < 8; $index++) {
                $product->images()->create(['path' => "products/{$product->id}-{$index}.jpg", 'sort_order' => $index]);
            }
        }
        $response = $this->get(route('shop'))->assertOk();
        foreach ($response->viewData('products') as $product) {
            $this->assertSame(1, $product->images->count());
            $this->assertSame(0, $product->images->first()->sort_order);
        }
        $this->get(route('products.show', $products->first()))->assertOk()->assertViewHas('product', fn (Product $product): bool => $product->images->count() === 8);
    }
}
