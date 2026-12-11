<?php

namespace App\Services;

use App\Enums\ProductSource;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Package;
use App\Models\Product;
use App\Support\ModelCode;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class WarehouseSync
{
    public function __construct(private readonly CatalogDeletion $deletion, private readonly AuditLogger $audit, private readonly UniqueSlugGenerator $slugs) {}

    /**
     * @param  array<string, mixed>  $manifest
     * @return array<string, mixed>
     */
    public function preview(array $manifest, bool $lock = false): array
    {
        Validator::make($manifest, [
            'source_sha256' => ['required', 'regex:/^[a-f0-9]{64}$/'], 'rows' => ['required', 'array', 'min:1', 'max:10000'],
            'rows.*.kind' => ['required', 'in:item,header,total'],
            'rows.*.warehouse_id' => ['required_if:rows.*.kind,item', 'nullable', 'regex:/^[0-9]+$/'],
            'rows.*.model' => ['required_if:rows.*.kind,item', 'nullable', 'string', 'max:255'],
            'rows.*.selling_price' => ['required_if:rows.*.kind,item', 'nullable', 'numeric', 'min:0', 'max:9999999999.99'],
        ])->validate();
        $completed = AuditLog::query()->where('action', 'warehouse_sync_completed')->where('new_values->source_sha256', $manifest['source_sha256'])->first();
        if ($completed) {
            return array_replace($completed->new_values, ['already_applied' => true]);
        }
        $products = Product::query()->with(['images', 'specs'])->orderBy('id')->when($lock, fn ($query) => $query->lockForUpdate())->get();
        $packages = Package::query()->with('items.product')->orderBy('id')->when($lock, fn ($query) => $query->lockForUpdate())->get();
        $categories = Category::query()->orderBy('id')->when($lock, fn ($query) => $query->lockForUpdate())->get();
        $index = [];
        foreach ($products as $product) {
            foreach ([$product->model_number, $product->sku] as $code) {
                if (filled($code)) {
                    $index[$this->normalize($code)][$product->id] = $product;
                }
            }
        }
        $rows = [];
        $seen = [];
        $targets = [];
        foreach ($manifest['rows'] as $source) {
            if ($source['kind'] !== 'item') {
                $rows[] = ['action' => 'skip', 'reason' => $source['kind']];

                continue;
            }
            $identity = $this->normalize($source['model']);
            $sku = 'WH-'.$source['warehouse_id'];
            $candidates = array_replace($index[$identity] ?? [], $index[$this->normalize($sku)] ?? []);
            $product = count($candidates) === 1 ? reset($candidates) : null;
            $reason = count($candidates) > 1 ? 'Ambiguous complete model or SKU' : null;
            if ($product && filled($product->model_number) && $this->normalize($product->model_number) !== $identity) {
                $reason = 'Warehouse SKU belongs to a different complete model';
            }
            if (isset($seen[$identity]) || ($product && isset($targets[$product->id]))) {
                $reason = 'Duplicate source model or target';
            }
            $seen[$identity] = true;
            if ($product) {
                $targets[$product->id] = true;
            }
            $price = (string) BigDecimal::of((string) $source['selling_price'])->toScale(2, RoundingMode::HalfUp);
            if (BigDecimal::of($price)->isPositive() && $product) {
                if ($product->sale_price !== null && (BigDecimal::of($product->sale_price)->isLessThanOrEqualTo(0) || BigDecimal::of($product->sale_price)->isGreaterThanOrEqualTo($price))) {
                    $reason = 'Existing sale price conflicts with selling price';
                }
            }
            $action = $reason ? 'conflict' : ($product ? (BigDecimal::of($price)->isZero() || BigDecimal::of($product->price)->isEqualTo($price) ? 'matched' : 'price') : (BigDecimal::of($price)->isPositive() ? 'create' : 'unpriced_missing'));
            $rows[] = ['action' => $action, 'reason' => $reason, 'id' => $product?->id, 'sku' => $product !== null ? $product->sku : $sku, 'model' => $source['model'], 'price' => $price, 'source' => $source];
        }
        $zero = $products->filter(fn (Product $product): bool => $this->isStaleWarehouseQuote($product, $targets));
        $protected = $this->deletion->protectedProducts($zero->modelKeys());
        $cleanup = $zero->map(fn (Product $product): array => ['id' => $product->id, 'sku' => $product->sku, 'action' => isset($protected[$product->id]) ? 'draft' : 'delete', 'reason' => $protected[$product->id] ?? null])->values()->all();
        $hidePackages = $packages->filter(fn (Package $package): bool => $package->requiresQuote())->modelKeys();
        $token = hash('sha256', json_encode([$manifest, $rows, $cleanup, $products->toArray(), $packages->toArray(), $categories->map->getAttributes()->all()], JSON_THROW_ON_ERROR));

        return ['already_applied' => false, 'source_sha256' => $manifest['source_sha256'], 'rows' => $rows, 'cleanup' => $cleanup, 'hide_packages' => $hidePackages, 'token' => $token];
    }

    /**
     * @param  array<string, mixed>  $manifest
     * @return array<string, mixed>
     */
    public function apply(array $manifest, string $token): array
    {
        return Cache::lock('warehouse-sync', 1800)->block(5, function () use ($manifest, $token): array {
            $result = DB::transaction(function () use ($manifest, $token): array {
                $preview = $this->preview($manifest, true);
                if ($preview['already_applied']) {
                    return $preview;
                }
                if (! hash_equals($preview['token'], $token)) {
                    throw new RuntimeException('Catalog changed. Review a fresh preview.');
                }
                if (collect($preview['rows'])->contains('action', 'conflict')) {
                    throw new RuntimeException('Resolve all matching and sale-price conflicts first.');
                }
                $category = Category::query()->where('slug', 'other-equipment')->first();
                foreach ($preview['rows'] as $row) {
                    if (! in_array($row['action'], ['price', 'create'], true)) {
                        continue;
                    }
                    $product = $row['action'] === 'price' ? Product::query()->findOrFail($row['id']) : new Product([
                        'sku' => $row['sku'], 'model_number' => $row['model'], 'name_en' => $row['model'], 'name_ar' => $row['model'],
                        'slug' => $this->slugs->generate($row['sku'], 'product', new Product), 'category_id' => $category?->id,
                        'status' => ProductStatus::Draft, 'type' => ProductType::Simple, 'source' => ProductSource::WarehouseSync, 'sale_price' => null,
                        'stock_quantity' => null, 'low_stock_threshold' => 5, 'featured' => false,
                    ]);
                    $old = $product->getAttributes();
                    $product->price = $row['price'];
                    $product->save();
                    $this->audit->log('warehouse_price_reconciled', $product, $old, $product->getAttributes());
                }
                foreach ($preview['cleanup'] as $row) {
                    $product = Product::query()->findOrFail($row['id']);
                    if ($row['action'] === 'delete') {
                        $this->deletion->product($product);
                    } else {
                        $old = $product->getAttributes();
                        $product->update(['status' => ProductStatus::Draft]);
                        $this->audit->log('warehouse_component_hidden', $product, $old, $product->getAttributes());
                    }
                }
                foreach ($preview['hide_packages'] as $id) {
                    $package = Package::query()->findOrFail($id);
                    $old = $package->getAttributes();
                    $package->update(['status' => ProductStatus::Inactive]);
                    $this->audit->log('warehouse_package_hidden', $package, $old, $package->getAttributes());
                }
                $preview['applied'] = true;
                $this->audit->log('warehouse_sync_completed', newValues: $preview);

                return $preview;
            });

            return $result + ['cleanup_failures' => $this->deletion->cleanupFailures()];
        });
    }

    /**
     * Only quote-priced products that a warehouse pipeline created, and that this file
     * did not match at any price, are cleanup candidates. Manually created quote
     * products are never touched.
     *
     * @param  array<int, true>  $matched
     */
    private function isStaleWarehouseQuote(Product $product, array $matched): bool
    {
        return $product->requiresQuote()
            && $product->source->isWarehousePipeline()
            && ! isset($matched[$product->id]);
    }

    private function normalize(string $code): string
    {
        return ModelCode::normalize($code);
    }
}
