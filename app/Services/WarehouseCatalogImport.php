<?php

namespace App\Services;

use App\Enums\ProductSource;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductBrand;
use App\Support\ModelCode;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class WarehouseCatalogImport
{
    public function __construct(
        private readonly UniqueSlugGenerator $slugs,
        private readonly ProductImageStorage $images,
        private readonly AuditLogger $audit,
        private readonly InventoryService $inventory,
    ) {}

    /** @param array<string, mixed> $manifest @return array<string, mixed> */
    public function preview(array $manifest, bool $lock = false): array
    {
        $this->validateManifest($manifest);
        $applied = AuditLog::query()->where('action', 'warehouse_import_applied')
            ->where('new_values->source_sha256', $manifest['source_sha256'])->first();
        if ($applied !== null) {
            return ['already_applied' => true, 'audit_id' => $applied->id, 'rows' => [], 'stock_total' => 0, 'token' => ''];
        }

        $products = Product::query()->orderBy('id')->when($lock, fn ($query) => $query->lockForUpdate())->get();
        $categories = Category::query()->orderBy('id')->when($lock, fn ($query) => $query->lockForUpdate())->get()->keyBy('slug');
        $brands = ProductBrand::query()->orderBy('id')->when($lock, fn ($query) => $query->lockForUpdate())->get()->keyBy('name');
        $indexes = [];
        foreach ($products as $product) {
            foreach ([$product->sku, $product->model_number] as $identity) {
                if (filled($identity)) {
                    $indexes[$this->normalize($identity)][$product->id] = $product;
                }
            }
        }

        $rows = [];
        $targets = [];
        $sourceIdentities = [];
        $stockTotal = 0;
        foreach ($manifest['rows'] as $source) {
            if (blank($source['item'] ?? null)) {
                $rows[] = ['source_row' => $source['source_row'], 'action' => 'skip_total', 'reason' => 'Totals row', 'stock' => 0];

                continue;
            }

            $item = trim($source['item']);
            $sku = 'WH-'.$source['warehouse_id'];
            $listing = $source['listing'] ?? [];
            $stock = $source['administration'] + $source['warehouse'];
            $stockTotal += $stock;
            $candidates = array_replace($indexes[$this->normalize($sku)] ?? [], $indexes[$this->normalize($item)] ?? []);
            $target = count($candidates) === 1 ? reset($candidates) : null;
            $reason = count($candidates) > 1 ? 'Multiple products match the SKU or full model' : null;
            if (isset($sourceIdentities[$this->normalize($item)])) {
                $reason = 'Duplicate full model in the source file';
            }
            $sourceIdentities[$this->normalize($item)] = true;
            if ($target !== null) {
                if (isset($targets[$target->id])) {
                    $reason = 'Multiple source rows match the same product';
                }
                if ($this->normalize($target->sku) === $this->normalize($sku)
                    && $this->normalize($target->model_number ?? '') !== $this->normalize($item)) {
                    $reason = 'Warehouse SKU is already assigned to a different model';
                }
                $targets[$target->id] = true;
            }
            $brand = isset($listing['brand']) ? $brands->get($listing['brand']) : null;
            $category = isset($listing['category_slug']) ? $categories->get($listing['category_slug']) : null;
            $notes = $listing['review_notes'] ?? [];
            if ($brand === null) {
                $notes[] = 'Brand needs review';
            }
            if ($category === null) {
                $notes[] = 'Category needs review';
            }
            if (empty($listing['source_urls'])) {
                $notes[] = 'Exact manufacturer listing not verified';
            }
            if (empty($listing['image_path'])) {
                $notes[] = 'Verified photo unavailable';
            }
            $rows[] = [
                'source_row' => $source['source_row'], 'warehouse_id' => $source['warehouse_id'],
                'item' => $item, 'sku' => $sku, 'stock' => $stock,
                'action' => $reason !== null ? 'conflict' : ($target !== null ? 'update' : 'create'),
                'reason' => $reason, 'target_id' => $target?->id,
                'before' => $target?->getAttributes(), 'brand' => $brand?->name,
                'category_id' => $category?->id, 'listing' => $listing, 'review_notes' => array_values(array_unique($notes)),
            ];
        }

        $rows = $this->withOpenOrderReservations($rows);

        return [
            'already_applied' => false, 'source_sha256' => $manifest['source_sha256'], 'rows' => $rows,
            'stock_total' => $stockTotal,
            'token' => hash('sha256', json_encode([$manifest, $rows], JSON_THROW_ON_ERROR)),
        ];
    }

    /** @param array<string, mixed> $manifest @return array<string, mixed> */
    public function apply(array $manifest, string $expectedToken, bool $deferImages = false): array
    {
        return Cache::lock('warehouse-catalog-import', 1800)->block(5, function () use ($manifest, $expectedToken, $deferImages): array {
            $uploadedImages = [];
            try {
                return DB::transaction(function () use ($manifest, $expectedToken, $deferImages, &$uploadedImages): array {
                    $deferredImages = [];
                    $preview = $this->preview($manifest, true);
                    if ($preview['already_applied']) {
                        return $preview;
                    }
                    if (! hash_equals($preview['token'], $expectedToken)) {
                        throw new RuntimeException('The catalog or manifest changed. Generate and review a new preview.');
                    }
                    if (collect($preview['rows'])->contains('action', 'conflict')) {
                        throw new RuntimeException('Resolve the reported conflicts before applying this batch.');
                    }
                    foreach ($preview['rows'] as $row) {
                        $imageDeferred = false;
                        if ($row['action'] === 'skip_total') {
                            continue;
                        }
                        if ($row['action'] === 'update') {
                            $product = Product::query()->findOrFail($row['target_id']);
                            $oldStock = $product->stock_quantity;
                            $product->update(['stock_quantity' => $row['new_stock']]);
                            $this->audit->stockChanged($product, $oldStock, $row['new_stock']);
                        } else {
                            $listing = $row['listing'];
                            $product = Product::create([
                                'sku' => $row['sku'], 'model_number' => $row['item'],
                                'slug' => $this->slugs->generate($row['sku'], 'warehouse-product', new Product),
                                'name_en' => $listing['name_en'] ?? $row['item'],
                                'name_ar' => $listing['name_ar'] ?? $row['item'],
                                'description_en' => $listing['description_en'] ?? null,
                                'description_ar' => $listing['description_ar'] ?? null,
                                'brand' => $row['brand'], 'category_id' => $row['category_id'],
                                'price' => '1000.00', 'sale_price' => null,
                                'stock_quantity' => $row['stock'], 'low_stock_threshold' => 5,
                                'status' => ProductStatus::Draft, 'type' => ProductType::Simple,
                                'source' => ProductSource::WarehouseImport, 'featured' => false,
                            ]);
                            foreach ($listing['specs'] ?? [] as $sortOrder => $spec) {
                                $product->specs()->create([
                                    'spec_key' => $spec['key'], 'spec_value_en' => $spec['value_en'],
                                    'spec_value_ar' => $spec['value_ar'], 'sort_order' => $sortOrder,
                                ]);
                            }
                            if (! empty($listing['image_path'])) {
                                if ($deferImages) {
                                    $imageDeferred = true;
                                    $deferredImages[] = [
                                        'product_id' => $product->id, 'sku' => $product->sku,
                                        'image_path' => $listing['image_path'], 'image_sha256' => $listing['image_sha256'],
                                    ];
                                } else {
                                    $file = new UploadedFile($listing['image_path'], basename($listing['image_path']), test: true);
                                    $uploadedImages[] = $this->images->store($product, $file);
                                }
                            }
                            $this->audit->productCreated($product, $product->getAttributes());
                        }
                        $this->audit->log('warehouse_item_imported', $product,
                            oldValues: $row['before'], newValues: [
                                'source_sha256' => $manifest['source_sha256'], 'source_row' => $row['source_row'],
                                'warehouse_id' => $row['warehouse_id'], 'physical_count' => $row['stock'],
                                'reserved_for_open_orders' => $row['reserved'] ?? 0,
                                'stock_quantity' => $row['new_stock'] ?? $row['stock'],
                                'source_urls' => $row['listing']['source_urls'] ?? [], 'review_notes' => $row['review_notes'],
                                'image_upload_deferred' => $imageDeferred,
                            ]);
                    }
                    $audit = $this->audit->log('warehouse_import_applied', newValues: [
                        'source_sha256' => $manifest['source_sha256'], 'source_name' => $manifest['source_name'],
                        'stock_total' => $preview['stock_total'],
                        'created' => collect($preview['rows'])->where('action', 'create')->count(),
                        'updated' => collect($preview['rows'])->where('action', 'update')->count(),
                        'deferred_images' => count($deferredImages),
                    ]);

                    return array_merge($preview, ['audit_id' => $audit->id, 'applied' => true, 'deferred_images' => $deferredImages]);
                });
            } catch (Throwable $exception) {
                foreach ($uploadedImages as $image) {
                    try {
                        $this->images->delete($image);
                    } catch (Throwable $cleanupException) {
                        Log::error('warehouse_import.image_cleanup_failed', ['storage_key' => $image->storage_key, 'exception' => $cleanupException]);
                    }
                }

                throw $exception;
            }
        });
    }

    /** @param array<string, mixed> $manifest */
    private function validateManifest(array $manifest): void
    {
        Validator::make($manifest, [
            'source_sha256' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/'],
            'source_name' => ['required', 'string', 'max:255'],
            'rows' => ['required', 'array', 'min:1', 'max:1000'],
            'rows.*.source_row' => ['required', 'integer', 'min:2', 'distinct'],
            'rows.*.warehouse_id' => ['nullable', 'integer', 'min:1', 'distinct'],
            'rows.*.item' => ['nullable', 'string', 'max:100'],
            'rows.*.total' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'rows.*.administration' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'rows.*.warehouse' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'rows.*.rma' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'rows.*.listing' => ['sometimes', 'array:name_en,name_ar,description_en,description_ar,brand,category_slug,specs,source_urls,image_path,image_sha256,review_notes'],
            'rows.*.listing.name_en' => ['sometimes', 'string', 'max:255'],
            'rows.*.listing.name_ar' => ['sometimes', 'string', 'max:255'],
            'rows.*.listing.description_en' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'rows.*.listing.description_ar' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'rows.*.listing.brand' => ['sometimes', 'nullable', 'string', 'max:100'],
            'rows.*.listing.category_slug' => ['sometimes', 'nullable', 'string', 'max:255'],
            'rows.*.listing.specs' => ['sometimes', 'array', 'max:50'],
            'rows.*.listing.specs.*' => ['array:key,value_en,value_ar'],
            'rows.*.listing.specs.*.key' => ['required', 'string', 'max:100'],
            'rows.*.listing.specs.*.value_en' => ['required', 'string', 'max:255'],
            'rows.*.listing.specs.*.value_ar' => ['required', 'string', 'max:255'],
            'rows.*.listing.source_urls' => ['sometimes', 'array', 'max:10'],
            'rows.*.listing.source_urls.*' => ['required', 'url:https', 'max:2048'],
            'rows.*.listing.image_path' => ['sometimes', 'nullable', 'string'],
            'rows.*.listing.image_sha256' => ['required_with:rows.*.listing.image_path', 'string', 'regex:/^[a-f0-9]{64}$/'],
            'rows.*.listing.review_notes' => ['sometimes', 'array', 'max:20'],
            'rows.*.listing.review_notes.*' => ['string', 'max:255'],
        ])->validate();
        $itemRows = collect($manifest['rows'])->filter(fn (array $row): bool => filled($row['item'] ?? null));
        foreach ($manifest['rows'] as $index => $row) {
            if ($row['total'] !== $row['administration'] + $row['warehouse'] + $row['rma']) {
                throw ValidationException::withMessages(["rows.{$index}.total" => 'Location quantities do not reconcile with the total.']);
            }
            if (filled($row['item'] ?? null) && empty($row['warehouse_id'])) {
                throw ValidationException::withMessages(["rows.{$index}.warehouse_id" => 'Item rows require a warehouse item ID.']);
            }
            if (blank($row['item'] ?? null)) {
                if (! empty($row['warehouse_id']) || $index !== array_key_last($manifest['rows'])) {
                    throw ValidationException::withMessages(["rows.{$index}.item" => 'Only the final totals row may have an empty item name.']);
                }
                foreach (['total', 'administration', 'warehouse', 'rma'] as $column) {
                    if ($row[$column] !== $itemRows->sum($column)) {
                        throw ValidationException::withMessages(["rows.{$index}.{$column}" => 'The totals row does not reconcile with the item rows.']);
                    }
                }
            }
            if (! empty($row['listing']['image_path'])) {
                $path = $row['listing']['image_path'];
                if (! is_file($path) || ! hash_equals($row['listing']['image_sha256'], hash_file('sha256', $path))) {
                    throw ValidationException::withMessages(["rows.{$index}.listing.image_path" => 'The prepared image is missing or changed.']);
                }
                Validator::make(['image' => new UploadedFile($path, basename($path), test: true)], [
                    'image' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:3072'],
                ])->validate();
            }
        }
    }

    /**
     * The warehouse file counts physical units only. Units already owed to open orders are
     * subtracted so a negative count (procurement demand) is not wiped by the import.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function withOpenOrderReservations(array $rows): array
    {
        $targets = collect($rows)->where('action', 'update')->pluck('target_id')->all();
        $reserved = $this->inventory->reservedForOpenOrders($targets);

        return array_map(function (array $row) use ($reserved): array {
            if ($row['action'] !== 'update') {
                return $row;
            }
            $row['reserved'] = $reserved[$row['target_id']] ?? 0;
            $row['new_stock'] = $row['stock'] - $row['reserved'];

            return $row;
        }, $rows);
    }

    private function normalize(string $value): string
    {
        return ModelCode::normalize($value);
    }
}
