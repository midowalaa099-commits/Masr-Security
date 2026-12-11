<?php

namespace Tests\Feature;

use App\Enums\ProductStatus;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Package;
use App\Models\Product;
use App\Models\User;
use App\Services\CatalogDeletion;
use App\Services\MediaStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogBulkActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_matching_records_are_frozen_across_pages_and_replay_preserves_later_edits(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $products = Product::factory()->count(17)->create(['name_en' => 'Selected model']);
        $other = Product::factory()->create(['name_en' => 'Unselected']);
        $response = $this->postJson(route('admin.catalog.preview'), ['entity' => 'products', 'action' => 'inactive', 'selection' => 'all_matching', 'filters' => ['search' => 'Selected model']])->assertOk()->assertJsonCount(17, 'rows');
        $createdAfterPreview = Product::factory()->create(['name_en' => 'Selected model']);
        $this->postJson(route('admin.catalog.apply'), ['token' => $response->json('token'), 'confirm' => true])->assertOk()->assertJsonCount(17, 'results');
        $this->assertSame(17, Product::query()->where('status', 'inactive')->count());
        $this->assertSame(ProductStatus::Active, $other->fresh()->status);
        $this->assertSame(ProductStatus::Active, $createdAfterPreview->fresh()->status);
        $products->first()->refresh()->update(['status' => ProductStatus::Active]);
        $this->postJson(route('admin.catalog.apply'), ['token' => $response->json('token'), 'confirm' => true])->assertOk()->assertJsonPath('already_applied', true);
        $this->assertSame(ProductStatus::Active, $products->first()->fresh()->status);
    }

    public function test_stale_preview_rolls_back_every_selected_change(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $products = Product::factory()->count(2)->create();
        $preview = $this->postJson(route('admin.catalog.preview'), ['entity' => 'products', 'action' => 'draft', 'selection' => 'selected', 'ids' => $products->modelKeys()])->assertOk();
        $products->last()->update(['price' => '135.42']);
        $this->postJson(route('admin.catalog.apply'), ['token' => $preview->json('token'), 'confirm' => true])->assertUnprocessable();
        $this->assertSame(0, Product::query()->where('status', 'draft')->count());
        $this->assertDatabaseMissing('audit_logs', ['action' => 'catalog_bulk_completed']);
    }

    public function test_delete_skips_package_components_and_keeps_audited_deleted_attributes(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $protected = Product::factory()->create();
        $unused = Product::factory()->create();
        $package = Package::factory()->create();
        $package->items()->create(['product_id' => $protected->id, 'quantity' => 1]);
        $preview = $this->postJson(route('admin.catalog.preview'), ['entity' => 'products', 'action' => 'delete', 'selection' => 'selected', 'ids' => [$protected->id, $unused->id]])->assertOk();
        $result = $this->postJson(route('admin.catalog.apply'), ['token' => $preview->json('token'), 'confirm' => true])->assertOk();
        $result->assertJsonPath('results.0.status', 'skipped')->assertJsonPath('results.1.status', 'applied');
        $this->assertModelExists($protected);
        $this->assertModelMissing($unused);
        $this->assertSame($unused->sku, AuditLog::query()->where('action', 'product_deleted')->first()->old_values['sku']);
    }

    public function test_new_package_reference_rejects_delete_preview(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $product = Product::factory()->create();
        $preview = $this->postJson(route('admin.catalog.preview'), ['entity' => 'products', 'action' => 'delete', 'selection' => 'selected', 'ids' => [$product->id]])->assertOk();
        Package::factory()->create()->items()->create(['product_id' => $product->id, 'quantity' => 1]);
        $this->postJson(route('admin.catalog.apply'), ['token' => $preview->json('token'), 'confirm' => true])->assertUnprocessable();
        $this->assertModelExists($product);
    }

    public function test_categories_delete_children_first_and_skip_used_branches(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $parent = Category::factory()->create();
        $child = Category::factory()->childOf($parent)->create();
        $used = Category::factory()->create();
        Product::factory()->for($used)->create();
        $preview = $this->postJson(route('admin.catalog.preview'), ['entity' => 'categories', 'action' => 'delete', 'selection' => 'selected', 'ids' => [$parent->id, $child->id, $used->id]])->assertOk();
        $this->postJson(route('admin.catalog.apply'), ['token' => $preview->json('token'), 'confirm' => true])->assertOk();
        $this->assertModelMissing($parent);
        $this->assertModelMissing($child);
        $this->assertModelExists($used);
    }

    public function test_bulk_routes_require_admin_ownership_and_confirmation(): void
    {
        $product = Product::factory()->create();
        $input = ['entity' => 'products', 'action' => 'draft', 'selection' => 'selected', 'ids' => [$product->id]];
        $this->postJson(route('admin.catalog.preview'), $input)->assertUnauthorized();
        $this->actingAs(User::factory()->create())->postJson(route('admin.catalog.preview'), $input)->assertForbidden();
        $this->actingAs(User::factory()->admin()->create());
        $preview = $this->postJson(route('admin.catalog.preview'), $input)->assertOk();
        $this->postJson(route('admin.catalog.apply'), ['token' => $preview->json('token')])->assertUnprocessable();
        $this->actingAs(User::factory()->admin()->create())->postJson(route('admin.catalog.apply'), ['token' => $preview->json('token'), 'confirm' => true])->assertForbidden();
    }

    public function test_assignments_and_zero_price_activation_are_reviewed(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $product = Product::factory()->create(['price' => 0, 'status' => ProductStatus::Draft]);
        $category = Category::factory()->create();
        $preview = $this->postJson(route('admin.catalog.preview'), ['entity' => 'products', 'action' => 'active', 'selection' => 'selected', 'ids' => [$product->id]])->assertOk();
        $this->postJson(route('admin.catalog.apply'), ['token' => $preview->json('token'), 'confirm' => true])->assertOk()->assertJsonPath('results.0.status', 'skipped');
        $preview = $this->postJson(route('admin.catalog.preview'), ['entity' => 'products', 'action' => 'category', 'value' => $category->id, 'selection' => 'selected', 'ids' => [$product->id]])->assertOk();
        $this->postJson(route('admin.catalog.apply'), ['token' => $preview->json('token'), 'confirm' => true])->assertOk();
        $this->assertSame($category->id, $product->fresh()->category_id);
    }

    public function test_a_new_child_invalidates_category_deletion_preview(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $category = Category::factory()->create();
        $preview = $this->postJson(route('admin.catalog.preview'), ['entity' => 'categories', 'action' => 'delete', 'selection' => 'selected', 'ids' => [$category->id]])->assertOk();
        Category::factory()->childOf($category)->create();
        $this->postJson(route('admin.catalog.apply'), ['token' => $preview->json('token'), 'confirm' => true])->assertUnprocessable();
        $this->assertModelExists($category);
    }

    public function test_rollback_keeps_photos_and_a_successful_delete_removes_them_after_commit(): void
    {
        Storage::fake('s3');
        $product = Product::factory()->create();
        $key = 'supabase/products/rollback.jpg';
        Storage::disk('s3')->put($key, 'image bytes');
        $product->images()->create(['path' => $key, 'storage_key' => $key, 'sort_order' => 0]);
        $deletion = app(CatalogDeletion::class);
        try {
            DB::transaction(function () use ($deletion, $product): void {
                $deletion->product($product);
                throw new \RuntimeException('Simulated failure');
            });
        } catch (\RuntimeException $exception) {
            $this->assertSame('Simulated failure', $exception->getMessage());
        }
        $this->assertDatabaseHas('products', ['id' => $product->id]);
        Storage::disk('s3')->assertExists($key);
        DB::transaction(fn () => $deletion->product(Product::query()->findOrFail($product->id)));
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        Storage::disk('s3')->assertMissing($key);
    }

    public function test_cleanup_failures_are_visible_and_audited_after_deletion_commits(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $product = Product::factory()->create();
        $key = 'supabase/products/failed.jpg';
        $product->images()->create(['path' => $key, 'storage_key' => $key, 'sort_order' => 0]);
        $this->mock(MediaStorage::class, fn ($mock) => $mock->shouldReceive('deleteMany')->once()->with([$key])->andReturn([$key]));
        $preview = $this->postJson(route('admin.catalog.preview'), ['entity' => 'products', 'action' => 'delete', 'selection' => 'selected', 'ids' => [$product->id]])->assertOk();
        $this->postJson(route('admin.catalog.apply'), ['token' => $preview->json('token'), 'confirm' => true])->assertOk()->assertJsonPath('cleanup_failures', [$key]);
        $this->assertModelMissing($product);
        $this->assertDatabaseHas('audit_logs', ['action' => 'catalog_storage_cleanup_failed']);
    }
}
