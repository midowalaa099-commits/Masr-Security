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

/** Reconcile prepared PDF listings without resetting existing inventory or package prices. */
class CatalogReconcile
{
    public function __construct(private readonly UniqueSlugGenerator $slugs, private readonly AuditLogger $audit) {}

    /** @param array<string, mixed> $manifest @return array<string, mixed> */
    public function preview(array $manifest, bool $publish = false, bool $lock = false): array
    {
        $this->validate($manifest);
        $phase = $publish ? 'publish' : 'stage';
        $batch = AuditLog::query()->where('action', 'catalog_reconcile_completed')
            ->where('new_values->source_sha256', $manifest['source_sha256'])->where('new_values->phase', $phase)->first();
        if ($batch !== null) {
            return ['already_applied' => true, 'audit_id' => $batch->id, 'rows' => [], 'token' => ''];
        }
        $products = Product::query()->with('images')->orderBy('id')->when($lock, fn ($query) => $query->lockForUpdate())->get();
        $categories = Category::query()->orderBy('id')->when($lock, fn ($query) => $query->lockForUpdate())->get()->keyBy('slug');
        $packages = Package::query()->with('items')->orderBy('id')->when($lock, fn ($query) => $query->lockForUpdate())->get();
        $index = [];
        foreach ($products as $product) {
            foreach ([$product->sku, $product->model_number] as $identity) {
                if (filled($identity)) {
                    $index[$this->normalize($identity)][$product->id] = $product;
                }
            }
        }
        $rows = [];
        $identities = [];
        $targets = [];
        foreach ($manifest['rows'] as $source) {
            if (in_array($source['kind'], ['header', 'total'], true)) {
                $rows[] = ['action' => 'skip', 'reason' => $source['kind'], 'source_row' => $source['source_row']];

                continue;
            }
            $identity = $this->normalize($source['model']);
            $sku = $source['sku'] ?? 'ED-'.strtoupper(substr(hash('sha256', mb_strtolower($identity)), 0, 20));
            $candidates = array_replace($index[$identity] ?? [], $index[$this->normalize($sku)] ?? []);
            if (isset($source['target_id'])) {
                $selected = $candidates[$source['target_id']] ?? null;
                if ($selected !== null && $this->normalize($selected->sku) === $this->normalize($sku)) {
                    $candidates = [$selected->id => $selected];
                } else {
                    $candidates = [];
                }
            }
            $product = count($candidates) === 1 ? reset($candidates) : null;
            $reason = count($candidates) > 1 ? 'Ambiguous SKU or complete model matches' : null;
            if (isset($source['target_id']) && $product === null) {
                $reason = 'Reviewed target does not match the SKU and model';
            }
            $sourceIdentity = $identity.(isset($source['target_id']) ? '|'.$this->normalize($sku) : '');
            if (isset($identities[$sourceIdentity]) || ($product !== null && isset($targets[$product->id]))) {
                $reason = 'Duplicate model or target in prepared data';
            }
            $identities[$sourceIdentity] = true;
            if ($product !== null) {
                $targets[$product->id] = true;
                if ($this->normalize($product->sku) === $this->normalize($sku)
                    && filled($product->model_number) && $this->normalize($product->model_number) !== $identity) {
                    $reason = 'SKU belongs to another complete model';
                }
            }
            $category = $categories->get($source['category_slug']);
            if ($category === null && ! collect($manifest['categories'] ?? [])->contains('slug', $source['category_slug'])) {
                $reason = 'Category missing from catalogue and prepared definitions';
            }
            $price = array_key_exists('selling_price', $source) ? $this->price($source['selling_price']) : ($product !== null ? $product->price : '0.00');
            if ($product?->sale_price !== null && BigDecimal::of($product->sale_price)->isGreaterThanOrEqualTo($price)) {
                $reason = 'Existing sale price conflicts with new regular price; review required';
            }
            if ($publish && $product !== null) {
                $staged = AuditLog::query()->where('action', 'catalog_row_reconciled')->where('entity_id', $product->id)
                    ->where('new_values->source_sha256', $manifest['source_sha256'])->where('new_values->phase', 'stage')->first();
                if ($staged === null) {
                    $reason = 'Stage and review this row before publication';
                } else {
                    $stagedAttributes = $staged->new_values['attributes'];
                    foreach (['price', 'sale_price', 'stock_quantity', 'category_id', 'status', 'name_en', 'name_ar', 'model_number', 'sku', 'description_en', 'description_ar'] as $attribute) {
                        $before = $stagedAttributes[$attribute] ?? null;
                        $current = $product->getAttributes()[$attribute] ?? null;
                        $same = in_array($attribute, ['price', 'sale_price'], true) && $before !== null && $current !== null
                            ? BigDecimal::of((string) $before)->isEqualTo((string) $current)
                            : (string) $before === (string) $current;
                        if (! $same) {
                            $reason = 'An admin edited the staged listing; review a separate batch instead of overwriting it';
                        }
                    }
                }
            }
            if ($publish && ($product === null || $product->images->isEmpty())) {
                $reason = 'Stage the product and upload a working photo before publication';
            }
            $rows[] = [
                'source_row' => $source['source_row'], 'action' => $reason !== null ? 'conflict' : ($product !== null ? 'update' : 'create'),
                'reason' => $reason, 'target_id' => $product?->id, 'sku' => $product !== null ? $product->sku : $sku,
                'model' => $source['model'], 'price' => $price, 'quote' => BigDecimal::of($price)->isZero(),
                'stock' => $product !== null ? $product->stock_quantity : ($source['administration'] + $source['warehouse']),
                'category_slug' => $source['category_slug'], 'source' => $source,
                'before' => $product?->getAttributes(), 'images' => $product?->images->map->getAttributes()->all() ?? [],
            ];
        }

        return [
            'already_applied' => false, 'phase' => $phase, 'rows' => $rows,
            'token' => hash('sha256', json_encode([$manifest, $phase, $rows, $categories->map->getAttributes()->all(), $packages->toArray()], JSON_THROW_ON_ERROR)),
        ];
    }

    /** @param array<string, mixed> $manifest @return array<string, mixed> */
    public function apply(array $manifest, string $expectedToken, bool $publish = false): array
    {
        return Cache::lock('catalog-reconcile', 1800)->block(5, fn (): array => DB::transaction(function () use ($manifest, $expectedToken, $publish): array {
            $preview = $this->preview($manifest, $publish, true);
            if ($preview['already_applied']) {
                return $preview;
            }
            if (! hash_equals($preview['token'], $expectedToken)) {
                throw new RuntimeException('The catalogue or prepared data changed. Review a fresh preview.');
            }
            if (collect($preview['rows'])->contains('action', 'conflict')) {
                throw new RuntimeException('Resolve all conflicts before applying the batch.');
            }
            foreach ($manifest['categories'] ?? [] as $definition) {
                Category::firstOrCreate(['slug' => $definition['slug']], [
                    'name_en' => $definition['name_en'], 'name_ar' => $definition['name_ar'],
                    'is_active' => true, 'sort_order' => 50,
                ]);
            }
            $categories = Category::query()->get()->keyBy('slug');
            foreach ($preview['rows'] as $row) {
                if ($row['action'] === 'skip') {
                    continue;
                }
                $source = $row['source'];
                $listing = $source['listing'] ?? [];
                $product = $row['target_id'] !== null ? Product::query()->findOrFail($row['target_id']) : new Product([
                    'sku' => $row['sku'], 'model_number' => $row['model'],
                    'slug' => $this->slugs->generate($row['sku'], 'catalog-product', new Product),
                    'name_en' => $listing['name_en'] ?? $row['model'], 'name_ar' => $listing['name_ar'] ?? $row['model'],
                    'description_en' => $listing['description_en'] ?? null, 'description_ar' => $listing['description_ar'] ?? null,
                    'brand' => $listing['brand'] ?? null, 'sale_price' => null,
                    'stock_quantity' => $row['stock'], 'low_stock_threshold' => 5, 'status' => ProductStatus::Draft,
                    'type' => ProductType::Simple, 'source' => ProductSource::CatalogReconcile, 'featured' => false,
                ]);
                $product->price = $row['price'];
                $product->category_id = $categories->get($row['category_slug'])->id;
                if ($publish) {
                    $product->status = ProductStatus::Active;
                }
                $product->save();
                if ($row['action'] === 'create') {
                    foreach ($listing['specs'] ?? [] as $position => $spec) {
                        $product->specs()->create(['spec_key' => $spec['key'], 'spec_value_en' => $spec['value_en'], 'spec_value_ar' => $spec['value_ar'], 'sort_order' => $position]);
                    }
                }
                $this->audit->log('catalog_row_reconciled', $product, oldValues: $row['before'], newValues: [
                    'source_sha256' => $manifest['source_sha256'], 'phase' => $preview['phase'],
                    'source_row' => $row['source_row'], 'attributes' => $product->getAttributes(),
                    'source_urls' => $source['source_urls'] ?? [], 'review_notes' => $source['review_notes'] ?? [],
                ]);
                $row['target_id'] = $product->id;
            }
            if ($publish) {
                $this->publishKits($manifest['kits'] ?? []);
            }
            $audit = $this->audit->log('catalog_reconcile_completed', newValues: [
                'source_sha256' => $manifest['source_sha256'], 'source_name' => $manifest['source_name'],
                'phase' => $preview['phase'], 'manifest_sha256' => hash('sha256', json_encode($manifest, JSON_THROW_ON_ERROR)),
                'rows' => count($preview['rows']), 'created' => collect($preview['rows'])->where('action', 'create')->count(),
                'matched' => collect($preview['rows'])->where('action', 'update')->count(),
            ]);

            return array_merge($preview, ['applied' => true, 'audit_id' => $audit->id]);
        }));
    }

    /** @param array<int, array<string, mixed>> $kits */
    private function publishKits(array $kits): void
    {
        foreach ($kits as $kit) {
            $componentSkus = array_column($kit['components'], 'sku');
            if (count($componentSkus) !== count(array_unique($componentSkus))) {
                throw new RuntimeException('A kit cannot contain duplicate component SKUs.');
            }
            if (Package::query()->where('slug', $kit['slug'])->exists()) {
                throw new RuntimeException('A package already uses the requested kit slug; existing packages are preserved.');
            }
            $products = Product::query()->whereIn('sku', array_column($kit['components'], 'sku'))->lockForUpdate()->get()->keyBy('sku');
            $verified = true;
            $roles = [];
            foreach ($kit['components'] as $component) {
                $product = $products->get($component['sku']);
                if ($product === null || ! $product->isActive()) {
                    throw new RuntimeException('All kit components must exist and be active.');
                }
                $roles[$component['role']] = ($roles[$component['role']] ?? 0) + $component['quantity'];
                $verified = $verified && $component['compatible'] && ! empty($component['source_urls']);
            }
            if (($roles['camera_bullet'] ?? 0) !== $kit['camera_count'] / 2
                || ($roles['camera_dome'] ?? 0) !== $kit['camera_count'] / 2
                || ($roles['recorder'] ?? 0) !== 1 || ($roles['storage'] ?? 0) !== 1
                || ($roles['cable'] ?? 0) < 1 || ($roles['power'] ?? 0) < 1
                || ($roles['connector'] ?? 0) < $kit['camera_count'] * 2
                || $kit['recorder_channels'] < $kit['camera_count']
                || $kit['storage_tb'] !== ($kit['camera_count'] === 4 ? 1 : 2)) {
                throw new RuntimeException('A kit must include balanced cameras, recorder capacity, storage, power, cabling and connectors.');
            }
            $package = Package::create([
                'slug' => $kit['slug'], 'name_en' => $kit['name_en'], 'name_ar' => $kit['name_ar'],
                'description_en' => $kit['description_en'], 'description_ar' => $kit['description_ar'],
                'base_price' => $verified ? null : '0.00', 'use_component_pricing' => true,
                'discount_amount' => '0.00', 'status' => ProductStatus::Active, 'featured' => true,
            ]);
            foreach ($kit['components'] as $component) {
                $package->items()->create(['product_id' => $products->get($component['sku'])->id, 'quantity' => $component['quantity']]);
            }
            $this->audit->log('catalog_kit_published', $package, newValues: ['compatibility_verified' => $verified, 'recipe' => $kit]);
        }
    }

    public function normalize(string $value): string
    {
        return ModelCode::normalize($value);
    }

    private function price(string $value): string
    {
        return (string) BigDecimal::of($value)->toScale(2, RoundingMode::HalfUp);
    }

    /** @param array<string, mixed> $manifest */
    private function validate(array $manifest): void
    {
        Validator::make($manifest, [
            'source_sha256' => ['required', 'regex:/^[a-f0-9]{64}$/'], 'source_name' => ['required', 'string', 'max:255'],
            'categories' => ['sometimes', 'array', 'max:30'], 'categories.*.slug' => ['required', 'string', 'max:255', 'distinct'],
            'categories.*.name_en' => ['required', 'string', 'max:255'], 'categories.*.name_ar' => ['required', 'string', 'max:255'],
            'rows' => ['required', 'array', 'min:1', 'max:1000'], 'rows.*.source_row' => ['required', 'string', 'max:100', 'distinct'],
            'rows.*.kind' => ['required', 'in:item,header,total'], 'rows.*.model' => ['required_if:rows.*.kind,item', 'nullable', 'string', 'max:100'],
            'rows.*.sku' => ['sometimes', 'string', 'max:100'],
            'rows.*.target_id' => ['sometimes', 'integer', 'min:1'],
            'rows.*.selling_price' => ['sometimes', 'required', 'string', 'regex:/^\d{1,9}(\.\d{1,6})?$/'],
            'rows.*.category_slug' => ['required_if:rows.*.kind,item', 'string', 'max:255'],
            'rows.*.administration' => ['required_if:rows.*.kind,item', 'integer', 'min:0'],
            'rows.*.warehouse' => ['required_if:rows.*.kind,item', 'integer', 'min:0'],
            'rows.*.rma' => ['required_if:rows.*.kind,item', 'integer', 'min:0'],
            'rows.*.listing' => ['sometimes', 'array:name_en,name_ar,description_en,description_ar,brand,specs'],
            'rows.*.listing.name_en' => ['sometimes', 'string', 'max:255'], 'rows.*.listing.name_ar' => ['sometimes', 'string', 'max:255'],
            'rows.*.listing.brand' => ['sometimes', 'nullable', 'string', 'exists:product_brands,name'],
            'rows.*.listing.description_en' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'rows.*.listing.description_ar' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'rows.*.listing.specs' => ['sometimes', 'array', 'max:50'],
            'rows.*.listing.specs.*.key' => ['required', 'string', 'max:100'],
            'rows.*.listing.specs.*.value_en' => ['required', 'string', 'max:255'], 'rows.*.listing.specs.*.value_ar' => ['required', 'string', 'max:255'],
            'rows.*.source_urls' => ['sometimes', 'array', 'max:10'], 'rows.*.source_urls.*' => ['url:https', 'max:2048'],
            'rows.*.review_notes' => ['sometimes', 'array', 'max:20'], 'rows.*.review_notes.*' => ['string', 'max:500'],
            'kits' => ['sometimes', 'array', 'max:4'], 'kits.*.slug' => ['required', 'string', 'max:255', 'distinct'],
            'kits.*.name_en' => ['required', 'string', 'max:255'], 'kits.*.name_ar' => ['required', 'string', 'max:255'],
            'kits.*.description_en' => ['required', 'string', 'max:10000'], 'kits.*.description_ar' => ['required', 'string', 'max:10000'],
            'kits.*.camera_count' => ['required', 'integer', 'in:4,8'], 'kits.*.recorder_channels' => ['required', 'integer', 'min:4'],
            'kits.*.storage_tb' => ['required', 'integer', 'in:1,2'], 'kits.*.technology' => ['required', 'in:analog,ip'],
            'kits.*.components' => ['required', 'array', 'min:6', 'max:12'], 'kits.*.components.*.sku' => ['required', 'string'],
            'kits.*.components.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'kits.*.components.*.role' => ['required', 'in:camera_bullet,camera_dome,recorder,storage,power,cable,connector'],
            'kits.*.components.*.compatible' => ['required', 'boolean'], 'kits.*.components.*.source_urls' => ['present', 'array', 'max:10'],
            'kits.*.components.*.source_urls.*' => ['url:https', 'max:2048'],
        ])->validate();
    }
}
