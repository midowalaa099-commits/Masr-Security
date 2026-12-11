<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\MediaStorage;
use App\Services\ProductImageStorage;
use Illuminate\Database\QueryException;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;
use Throwable;

class ProductImageTest extends TestCase
{
    use RefreshDatabase;

    public function test_multiple_uploads_are_persistent_and_reference_images_are_labeled(): void
    {
        Storage::fake('s3');
        $product = Product::factory()->create();
        $this->actingAs(User::factory()->admin()->create())->post(route('admin.products.images.store', $product), [
            'images' => [UploadedFile::fake()->image('one.jpg'), UploadedFile::fake()->image('two.png')],
            'illustrative' => true, 'source_url' => 'https://example.com/product',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(2, $product->images()->count());
        $this->assertSame([0, 1], $product->images()->pluck('sort_order')->all());
        $this->assertTrue($product->images()->firstOrFail()->isIllustrative());
        $this->get(route('products.show', $product))->assertOk()->assertSee('Illustrative photo');
        $this->assertDatabaseHas('audit_logs', ['action' => 'product_photos_uploaded']);
        foreach ($product->images as $image) {
            Storage::disk('s3')->assertExists($image->storage_key);
        }
    }

    public function test_upload_limit_counts_existing_photos_and_rechecks_after_each_upload(): void
    {
        Storage::fake('s3');
        $product = Product::factory()->create();
        $this->actingAs(User::factory()->admin()->create());
        for ($index = 0; $index < 7; $index++) {
            $product->images()->create(['path' => "existing-{$index}.jpg", 'sort_order' => $index]);
        }
        $this->post(route('admin.products.images.store', $product), ['images' => [UploadedFile::fake()->image('8.jpg'), UploadedFile::fake()->image('9.jpg')]])->assertSessionHasErrors('images');
        $this->assertSame([], Storage::disk('s3')->allFiles());
        $this->post(route('admin.products.images.store', $product), ['image' => UploadedFile::fake()->image('8.jpg')])->assertSessionHasNoErrors();
        $this->post(route('admin.products.images.store', $product), ['image' => UploadedFile::fake()->image('9.jpg')])->assertSessionHasErrors('images');
        $this->assertSame(8, $product->images()->count());
    }

    public function test_invalid_uploads_and_unprivileged_uploads_are_rejected(): void
    {
        Storage::fake('s3');
        $product = Product::factory()->create();
        $this->post(route('admin.products.images.store', $product), ['image' => UploadedFile::fake()->image('x.jpg')])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->post(route('admin.products.images.store', $product), ['image' => UploadedFile::fake()->image('x.jpg')])->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->post(route('admin.products.images.store', $product), ['images' => [UploadedFile::fake()->create('bad.pdf', 100, 'application/pdf')]])->assertSessionHasErrors('images.0');
        $this->post(route('admin.products.images.store', $product), ['image' => UploadedFile::fake()->image('large.jpg')->size(3073)])->assertSessionHasErrors('image');
        $this->post(route('admin.products.images.store', $product), ['image' => UploadedFile::fake()->image('x.jpg'), 'images' => [UploadedFile::fake()->image('y.jpg')]])->assertSessionHasErrors('image');
        $this->assertDatabaseCount('product_images', 0);
        $this->assertSame([], Storage::disk('s3')->allFiles());
    }

    public function test_reordering_requires_a_complete_unique_list_from_one_product(): void
    {
        $product = Product::factory()->create();
        $one = $product->images()->create(['path' => 'one.jpg', 'sort_order' => 0]);
        $two = $product->images()->create(['path' => 'two.jpg', 'sort_order' => 1]);
        $other = Product::factory()->create()->images()->create(['path' => 'other.jpg', 'sort_order' => 7]);
        $this->actingAs(User::factory()->admin()->create());
        $this->postJson(route('admin.products.images.reorder'), ['product_id' => $product->id, 'ids' => [$two->id, $other->id]])->assertUnprocessable()->assertJsonValidationErrors('ids');
        $this->postJson(route('admin.products.images.reorder'), ['product_id' => $product->id, 'ids' => [$one->id, $one->id]])->assertUnprocessable();
        $this->postJson(route('admin.products.images.reorder'), ['product_id' => $product->id, 'ids' => [$one->id]])->assertUnprocessable();
        $this->postJson(route('admin.products.images.reorder'), ['product_id' => $product->id, 'ids' => [$two->id, $one->id]])->assertOk()->assertJson(['ok' => true]);
        $this->assertSame([$two->id, $one->id], $product->images()->pluck('id')->all());
        $this->assertSame(7, $other->fresh()->sort_order);
    }

    public function test_edit_gallery_has_no_nested_forms_and_escapes_image_urls(): void
    {
        $product = Product::factory()->create();
        $product->images()->create(['path' => "https://example.com/photo?name=O'Reilly&x=\"<script>alert(1)</script>", 'sort_order' => 0]);
        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.products.edit', $product))->assertOk();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $response->getContent());
        $html = $response->getContent();
        $depth = 0;
        preg_match_all('/<\/?form\b[^>]*>/i', $html, $matches);
        foreach ($matches[0] as $tag) {
            $depth += str_starts_with($tag, '</') ? -1 : 1;
            $this->assertLessThanOrEqual(1, $depth);
        }
        $this->assertSame(0, $depth);
        $response->assertSee('name="images[]" multiple', false);
    }

    public function test_deleting_a_reference_photo_removes_its_persistent_object(): void
    {
        Storage::fake('s3');
        $product = Product::factory()->create();
        $image = app(ProductImageStorage::class)->store($product, UploadedFile::fake()->image('reference.jpg'), illustrative: true);
        $this->actingAs(User::factory()->admin()->create())->delete(route('admin.products.images.destroy', $image))->assertRedirect();
        $this->assertDatabaseMissing('product_images', ['id' => $image->id]);
        Storage::disk('s3')->assertMissing($image->storage_key);
    }

    public function test_failed_photo_audit_rolls_back_rows_and_removes_uploaded_objects(): void
    {
        Storage::fake('s3');
        $product = Product::factory()->create();
        $this->mock(AuditLogger::class)->shouldReceive('log')->once()->andThrow(new RuntimeException('Audit unavailable.'));
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.products.images.store', $product), ['images' => [UploadedFile::fake()->image('one.jpg'), UploadedFile::fake()->image('two.jpg')]])
            ->assertRedirect()->assertSessionHasErrors('images');
        $this->assertDatabaseCount('product_images', 0);
        $this->assertSame([], Storage::disk('s3')->allFiles());
    }

    public function test_upload_compensation_never_deletes_an_image_that_committed_successfully(): void
    {
        Storage::fake('s3');
        $product = Product::factory()->create();
        $storage = app(ProductImageStorage::class);
        $image = $storage->store($product, UploadedFile::fake()->image('committed.jpg'));
        $storage->discardUploads([$image]);
        $this->assertDatabaseHas('product_images', ['id' => $image->id]);
        Storage::disk('s3')->assertExists($image->storage_key);
    }

    public function test_failed_photo_delete_preserves_the_gallery_and_shows_a_recoverable_error(): void
    {
        $product = Product::factory()->create();
        $image = $product->images()->create(['path' => 'supabase', 'storage_key' => 'supabase/products/one.jpg', 'sort_order' => 0]);
        $this->mock(MediaStorage::class)->shouldReceive('delete')->once()->andThrow(new RuntimeException('Storage unavailable.'));
        $this->actingAs(User::factory()->admin()->create())->delete(route('admin.products.images.destroy', $image))
            ->assertRedirect()->assertSessionHasErrors('images');
        $this->assertDatabaseHas('product_images', ['id' => $image->id]);
    }

    public function test_a_false_storage_delete_result_preserves_the_photo_and_shows_an_error(): void
    {
        $product = Product::factory()->create();
        $image = $product->images()->create(['path' => 'supabase', 'storage_key' => 'supabase/products/one.jpg', 'sort_order' => 0]);
        $disk = \Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('deleteDirectory')->once()->andReturn(true);
        $disk->shouldReceive('delete')->once()->with($image->storage_key)->andReturn(false);
        Storage::shouldReceive('disk')->with('s3')->andReturn($disk);
        $this->actingAs(User::factory()->admin()->create())->delete(route('admin.products.images.destroy', $image))
            ->assertRedirect()->assertSessionHasErrors('images');
        $this->assertDatabaseHas('product_images', ['id' => $image->id]);
    }

    public function test_real_storefront_fallback_is_used_for_the_matching_product(): void
    {
        $product = Product::factory()->create(['sku' => 'HIK-DOM-4MP']);

        $this->assertSame(
            'https://upload.wikimedia.org/wikipedia/commons/thumb/7/71/HIK-VISION_security_camera.JPG/960px-HIK-VISION_security_camera.JPG',
            $product->firstImageUrl(),
        );
    }

    public function test_uploaded_product_image_takes_priority_over_the_fallback(): void
    {
        $product = Product::factory()->create(['sku' => 'HIK-DOM-4MP']);
        $product->images()->create(['path' => 'products/exact-camera.jpg', 'sort_order' => 0]);

        $this->assertStringEndsWith('/storage/products/exact-camera.jpg', $product->firstImageUrl());
    }

    public function test_admin_can_upload_and_serve_an_image_for_an_existing_product(): void
    {
        Storage::fake('s3', ['url' => 'https://cdn.example.test']);
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create();
        $file = UploadedFile::fake()->image('camera.jpg', 640, 480);

        $this->actingAs($admin)
            ->post(route('admin.products.images.store', $product), ['image' => $file])
            ->assertRedirect();

        $image = $product->images()->firstOrFail();

        $this->assertSame('supabase', $image->path);
        $this->assertStringStartsWith('supabase/products/', $image->storage_key);
        $this->assertNull($image->content);
        $this->assertStringStartsWith('https://cdn.example.test/supabase/products/', $image->url);
        Storage::disk('s3')->assertExists($image->storage_key);
    }

    public function test_serving_a_product_image_does_not_create_a_customer_cart(): void
    {
        $customer = User::factory()->create();
        $product = Product::factory()->create();
        $image = $product->images()->create(['path' => 'database', 'sort_order' => 0]);
        $image->content()->create([
            'mime_type' => 'image/png',
            'contents' => base64_encode('image bytes'),
        ]);

        $this->actingAs($customer)
            ->get(route('product-images.show', $image))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $this->assertDatabaseMissing('carts', ['user_id' => $customer->id]);
    }

    public function test_supabase_product_image_uses_the_public_bucket_url(): void
    {
        config()->set('filesystems.disks.s3.url', 'https://example.supabase.co/storage/v1/object/public/masr-media');
        config()->set('filesystems.disks.s3.region', 'eu-central-1');
        config()->set('filesystems.disks.s3.bucket', 'masr-media');
        Storage::forgetDisk('s3');

        $product = Product::factory()->create();
        $image = $product->images()->create([
            'path' => 'supabase',
            'storage_key' => 'supabase/products/camera.jpg',
            'sort_order' => 0,
        ]);

        $this->assertSame(
            'https://example.supabase.co/storage/v1/object/public/masr-media/supabase/products/camera.jpg',
            $image->url,
        );
    }

    public function test_admin_can_create_a_product_with_an_image_and_optional_stock(): void
    {
        Storage::fake('s3');

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.products.store'), [
            'sku' => 'CAMERA-NEW-1',
            'name_en' => 'New Camera',
            'name_ar' => 'كاميرا جديدة',
            'slug' => '',
            'price' => '1500.00',
            'low_stock_threshold' => 5,
            'status' => 'active',
            'type' => 'simple',
            'images' => [UploadedFile::fake()->image('new-camera.png', 400, 300)],
        ])->assertRedirect();

        $product = Product::query()->where('sku', 'CAMERA-NEW-1')->firstOrFail();

        $this->assertNull($product->stock_quantity);
        $this->assertSame('camera-new-1', $product->slug);
        $image = $product->images()->firstOrFail();

        $this->assertSame('supabase', $image->path);
        Storage::disk('s3')->assertExists($image->storage_key);
    }

    public function test_new_images_follow_the_highest_existing_sort_order(): void
    {
        Storage::fake('s3');

        $product = Product::factory()->create();
        $product->images()->create(['path' => 'products/first.jpg', 'sort_order' => 0]);
        $product->images()->create(['path' => 'products/third.jpg', 'sort_order' => 2]);

        $storage = app(ProductImageStorage::class);
        $storage->storeMany($product, [
            UploadedFile::fake()->image('fourth.jpg'),
            UploadedFile::fake()->image('fifth.jpg'),
        ]);
        $lastImage = $storage->store($product, UploadedFile::fake()->image('sixth.jpg'));

        $this->assertSame([0, 2, 3, 4, 5], $product->images()->orderBy('sort_order')->pluck('sort_order')->all());
        $this->assertSame(5, $lastImage->sort_order);

        $emptyProduct = Product::factory()->create();
        $this->assertSame(0, $storage->store($emptyProduct, UploadedFile::fake()->image('first.jpg'))->sort_order);
    }

    public function test_uploaded_object_is_removed_when_product_image_persistence_fails(): void
    {
        Storage::fake('s3');
        $product = Product::factory()->make(['id' => -1]);

        $exception = null;

        try {
            DB::transaction(fn () => app(ProductImageStorage::class)->store($product, UploadedFile::fake()->image('failed.jpg')));
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString('product_images', $exception->getSql());
        $this->assertDatabaseCount('product_images', 0);
        Storage::disk('s3')->assertDirectoryEmpty('supabase');
    }

    public function test_image_persistence_exception_is_preserved_when_object_cleanup_fails(): void
    {
        Storage::fake('s3');
        $product = Product::factory()->make(['id' => -1]);

        $storage = $this->partialMock(MediaStorage::class);
        $storage->shouldReceive('store')->passthru();
        $storage->shouldReceive('delete')->once()->andThrow(new RuntimeException('Object cleanup failed.'));
        Log::spy();

        $exception = null;

        try {
            DB::transaction(fn () => app(ProductImageStorage::class)->store($product, UploadedFile::fake()->image('failed.jpg')));
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString('product_images', $exception->getSql());
        Log::shouldHaveReceived('error')->once()->with(
            'product_image.upload_cleanup_failed',
            \Mockery::on(static fn (array $context): bool => str_starts_with($context['storage_key'], 'supabase/products/')),
        );
    }
}
