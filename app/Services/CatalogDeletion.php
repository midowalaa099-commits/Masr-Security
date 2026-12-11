<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\PackageItem;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Support\Facades\DB;

class CatalogDeletion
{
    /** @var list<string> */
    private array $cleanupFailures = [];

    /** @var list<string> */
    private array $pendingKeys = [];

    private bool $cleanupPending = false;

    public function __construct(private readonly AuditLogger $audit, private readonly MediaStorage $media) {}

    /**
     * @param  list<int>  $ids
     * @return array<int, string>
     */
    public function protectedProducts(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $protected = [];
        foreach (PackageItem::query()->whereIn('product_id', $ids)->pluck('product_id') as $id) {
            $protected[(int) $id] = __('catalog.used_in_package');
        }
        foreach (CartItem::query()->where('cartable_type', Product::class)->whereIn('cartable_id', $ids)->pluck('cartable_id') as $id) {
            $protected[(int) $id] = __('catalog.used_in_cart');
        }
        $wanted = array_fill_keys($ids, true);
        foreach (OrderItem::query()->select(['id', 'orderable_type', 'orderable_id', 'inventory_snapshot'])->cursor() as $item) {
            if ($item->orderable_type === Product::class && isset($wanted[$item->orderable_id])) {
                $protected[(int) $item->orderable_id] = __('catalog.used_in_order');
            }
            foreach (array_keys($item->inventory_snapshot ?? []) as $id) {
                if (isset($wanted[$id])) {
                    $protected[(int) $id] = __('catalog.used_in_order');
                }
            }
        }

        return $protected;
    }

    /** Call inside a transaction after checking references under the product lock. */
    public function product(Product $product): void
    {
        $product->loadMissing(['images', 'specs']);
        $keys = $product->images->map(fn ($image) => $image->storage_key ?? (in_array($image->path, ['database', ProductImage::REFERENCE_PATH], true) ? null : $image->path))->filter()->all();
        $this->audit->log('product_deleted', $product, oldValues: $product->getAttributes() + [
            'images' => $product->images->map->getAttributes()->all(), 'specs' => $product->specs->map->getAttributes()->all(),
        ]);
        $product->delete();
        $this->cleanupAfterCommit($keys);
    }

    public function category(Category $category): void
    {
        $this->audit->log('category_deleted', $category, oldValues: $category->getAttributes());
        $key = $category->image;
        $category->delete();
        $this->cleanupAfterCommit($key ? [$key] : []);
    }

    /** @param list<string> $keys */
    private function cleanupAfterCommit(array $keys): void
    {
        $this->pendingKeys = array_merge($this->pendingKeys, $keys);
        if ($this->cleanupPending) {
            return;
        }
        $this->cleanupPending = true;
        DB::afterRollBack(function (): void {
            $this->pendingKeys = [];
            $this->cleanupPending = false;
        });
        DB::afterCommit(function (): void {
            $keys = $this->pendingKeys;
            $this->pendingKeys = [];
            $this->cleanupPending = false;
            foreach ($this->media->deleteMany($keys) as $key) {
                $this->cleanupFailures[] = $key;
                $this->audit->log('catalog_storage_cleanup_failed', newValues: ['storage_key' => $key]);
            }
        });
    }

    /** @return list<string> */
    public function cleanupFailures(): array
    {
        return $this->cleanupFailures;
    }
}
