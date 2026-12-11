<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProductImageStorage
{
    public function __construct(private readonly MediaStorage $storage) {}

    /** @param array<int, UploadedFile> $files @return array<int, ProductImage> */
    public function storeMany(Product $product, array $files, bool $illustrative = false): array
    {
        if ($files === []) {
            return [];
        }
        $uploaded = [];
        try {
            return DB::transaction(function () use ($product, $files, $illustrative, &$uploaded): array {
                Product::query()->whereKey($product->id)->lockForUpdate()->first();
                if ($product->images()->count() + count($files) > 8) {
                    throw ValidationException::withMessages(['images' => __('admin.image_limit')]);
                }
                $sortOrder = $this->nextSortOrder($product);
                foreach ($files as $file) {
                    $uploaded[] = $this->persist($product, $file, $sortOrder++, $illustrative);
                }

                return $uploaded;
            });
        } catch (Throwable $exception) {
            foreach ($uploaded as $image) {
                $this->cleanup($image->storage_key);
            }
            throw $exception;
        }
    }

    public function store(Product $product, UploadedFile $file, ?int $sortOrder = null, bool $illustrative = false): ProductImage
    {
        if ($sortOrder === null) {
            return $this->storeMany($product, [$file], $illustrative)[0];
        }

        return DB::transaction(function () use ($product, $file, $sortOrder, $illustrative): ProductImage {
            Product::query()->whereKey($product->id)->lockForUpdate()->first();
            if ($product->images()->count() >= 8) {
                throw ValidationException::withMessages(['images' => __('admin.image_limit')]);
            }

            return $this->persist($product, $file, $sortOrder, $illustrative);
        });
    }

    private function persist(Product $product, UploadedFile $file, int $sortOrder, bool $illustrative): ProductImage
    {
        $storageKey = $this->storage->store($file, 'products');
        try {
            return DB::transaction(fn (): ProductImage => $product->images()->create([
                'path' => $illustrative ? ProductImage::REFERENCE_PATH : 'supabase',
                'storage_key' => $storageKey,
                'sort_order' => $sortOrder,
            ]));
        } catch (Throwable $exception) {
            $this->cleanup($storageKey);
            throw $exception;
        }
    }

    private function cleanup(string $storageKey): void
    {
        try {
            $this->storage->delete($storageKey);
        } catch (Throwable $exception) {
            Log::error('product_image.upload_cleanup_failed', ['storage_key' => $storageKey, 'exception' => $exception]);
        }
    }

    /** @param array<int, ProductImage> $images */
    public function discardUploads(array $images): void
    {
        foreach ($images as $image) {
            if (! ProductImage::query()->whereKey($image->id)->exists()) {
                $this->cleanup($image->storage_key);
            }
        }
    }

    public function delete(ProductImage $image): void
    {
        if ($image->storage_key !== null) {
            $this->storage->delete($image->storage_key);
        } elseif ($image->path !== 'database') {
            $this->storage->delete($image->path);
        }

        $image->delete();
    }

    private function nextSortOrder(Product $product): int
    {
        return ((int) ($product->images()->max('sort_order') ?? -1)) + 1;
    }
}
