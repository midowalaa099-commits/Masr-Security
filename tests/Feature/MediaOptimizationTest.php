<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Services\MediaStorage;
use App\Services\MediaVariants;
use App\Services\SettingsService;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class MediaOptimizationTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['hero', 2659, 984, '640w', '1920w'])]
    #[TestWith(['logo', 1254, 1254, '160w', '320w'])]
    public function test_bundled_brand_images_use_responsive_webp_without_changing_settings(string $name, int $width, int $height, string $small, string $large): void
    {
        $source = '/images/branding/masr-security-'.$name.'.jpg';
        $key = $name === 'hero' ? 'hero_image' : 'site_logo';
        app(SettingsService::class)->set($key, $source);

        $response = $this->get('/')->assertOk();

        $response->assertSee('/images/branding/masr-security-'.$name.'-', false)
            ->assertSee($small, false)->assertSee($large, false);
        $this->assertDatabaseHas('settings', ['key' => $key, 'value' => $source]);
        $this->assertFileExists(public_path(ltrim($source, '/')));
        $attributes = app(MediaVariants::class)->attributes($source);
        $this->assertSame([$width, $height], [$attributes['width'], $attributes['height']]);
        $this->assertStringEndsWith('.webp', $attributes['src']);
    }

    public function test_upload_keeps_original_and_creates_transparent_responsive_images(): void
    {
        Storage::fake('s3');
        $image = imagecreatetruecolor(800, 400);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        ob_start();
        imagepng($image);
        $original = ob_get_clean();
        imagedestroy($image);
        $upload = UploadedFile::fake()->createWithContent('transparent.png', $original);

        $path = app(MediaStorage::class)->store($upload, 'products');
        $manifest = app(MediaVariants::class)->manifest($path);

        $this->assertSame($original, Storage::disk('s3')->get($path));
        $this->assertSame([160, 320, 640, 800], array_column($manifest['variants'], 'width'));
        $small = Storage::disk('s3')->get($manifest['variants'][0]['path']);
        $this->assertSame([160, 80], array_slice(getimagesizefromstring($small), 0, 2));
        $decoded = imagecreatefromstring($small);
        $this->assertSame(127, imagecolorsforindex($decoded, imagecolorat($decoded, 0, 0))['alpha']);
        imagedestroy($decoded);
        $attributes = app(MediaVariants::class)->attributes($path, 320);
        $this->assertStringContainsString('320.webp', $attributes['src']);
        $this->assertStringContainsString('640w', $attributes['srcset']);
    }

    public function test_optimization_failure_preserves_upload_and_original_url(): void
    {
        Storage::fake('s3');
        $this->mock(MediaVariants::class)->shouldReceive('generate')->once()->andThrow(new RuntimeException('Encoder unavailable'));

        $path = app(MediaStorage::class)->store(UploadedFile::fake()->image('original.jpg'), 'products');

        Storage::disk('s3')->assertExists($path);
        $this->assertStringContainsString($path, app(MediaStorage::class)->url($path));
    }

    public function test_preview_writes_nothing_and_apply_resumes_without_changing_catalog(): void
    {
        Storage::fake('s3');
        $source = 'supabase/products/optimization-test/original.jpg';
        $bytes = UploadedFile::fake()->image('original.jpg', 800, 400)->get();
        Storage::disk('s3')->put($source, $bytes);
        $product = Product::factory()->create(['price' => '1234.50', 'stock_quantity' => 7]);
        $product->images()->create(['path' => 'supabase', 'storage_key' => $source, 'sort_order' => 0]);
        $admin = User::factory()->admin()->create();
        $before = $product->fresh()->getAttributes();

        $this->artisan('media:optimize', ['--only' => 'supabase/products/optimization-test/'])->assertSuccessful();

        $this->assertSame([$source], Storage::disk('s3')->allFiles());
        $this->assertNull(app(MediaVariants::class)->manifest($source));
        $this->artisan('media:optimize', ['--apply' => true, '--admin' => $admin->id, '--only' => 'supabase/products/optimization-test/'])->assertSuccessful();
        $files = Storage::disk('s3')->allFiles();
        $this->artisan('media:optimize', ['--apply' => true, '--admin' => $admin->id, '--only' => 'supabase/products/optimization-test/'])->assertSuccessful();
        $this->assertSame($files, Storage::disk('s3')->allFiles());
        $this->assertSame($before, $product->fresh()->getAttributes());
        $this->assertSame($bytes, Storage::disk('s3')->get($source));
        $this->assertDatabaseCount('audit_logs', 1);
        $this->assertDatabaseHas('audit_logs', ['action' => 'media_optimized', 'user_id' => $admin->id]);
    }

    public function test_apply_rejects_non_admin_and_invalid_images_keep_their_original(): void
    {
        Storage::fake('s3');
        $user = User::factory()->create();
        $this->artisan('media:optimize', ['--apply' => true, '--admin' => $user->id])->assertFailed();
        Storage::disk('s3')->assertDirectoryEmpty('supabase');
        $this->assertDatabaseCount('audit_logs', 0);

        $this->expectException(RuntimeException::class);
        app(MediaVariants::class)->generate('supabase/invalid.png', 'not an image');
    }

    public function test_failed_derivative_cleanup_does_not_remove_the_original_photo(): void
    {
        Storage::fake('s3');
        $originalDisk = Storage::disk('s3');
        $upload = UploadedFile::fake()->image('original.jpg');
        $source = app(MediaStorage::class)->store($upload, 'products');
        $disk = \Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('deleteDirectory')->once()->andReturn(false);
        Storage::shouldReceive('disk')->with('s3')->andReturn($disk);

        try {
            app(MediaStorage::class)->delete($source);
            $this->fail('Expected the cleanup failure to be reported.');
        } catch (RuntimeException $exception) {
            $this->assertSame('The image derivatives could not be deleted.', $exception->getMessage());
        }

        $this->assertSame($upload->get(), $originalDisk->get($source));
        $this->assertSame($source, app(MediaVariants::class)->attributes($source)['src']);
    }
}
