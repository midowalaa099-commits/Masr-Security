<?php

namespace App\Services;

use App\Enums\ProductStatus;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductBrand;
use App\Models\ProductImage;
use App\Support\SearchPattern;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CatalogBulkActions
{
    public function __construct(private readonly AuditLogger $audit, private readonly CatalogDeletion $deletion) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Product>|Builder<Category>
     */
    public function query(string $entity, array $filters): Builder
    {
        $query = $entity === 'products' ? Product::query() : Category::query();
        if (filled($filters['search'] ?? null)) {
            $pattern = SearchPattern::contains($filters['search']);
            $query->where(function ($query) use ($pattern, $entity): void {
                $query->whereLike('name_en', $pattern, caseSensitive: false)->orWhereLike('name_ar', $pattern, caseSensitive: false);
                if ($entity === 'products') {
                    $query->orWhereLike('sku', $pattern, caseSensitive: false)->orWhereLike('model_number', $pattern, caseSensitive: false);
                }
            });
        }
        if (filled($filters['status'] ?? null)) {
            $query->where($entity === 'products' ? 'status' : 'is_active', $entity === 'products' ? $filters['status'] : $filters['status'] === 'active');
        }
        if ($entity === 'products') {
            $query->when($filters['category'] ?? null, fn ($query, $id) => $query->where('category_id', $id))
                ->when($filters['brand'] ?? null, fn ($query, $brand) => $query->where('brand', $brand));
            if (in_array($filters['pricing'] ?? null, ['priced', 'unpriced'], true)) {
                $query->where('price', $filters['pricing'] === 'priced' ? '>' : '<=', 0);
            }
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function preview(string $entity, array $input, int $actor): array
    {
        $query = $this->query($entity, $input['filters'] ?? []);
        if ($input['selection'] === 'selected') {
            $query->whereKey($input['ids']);
        }
        $models = collect($this->records($query->orderBy('id')));
        if ($models->isEmpty()) {
            throw ValidationException::withMessages(['bulk' => __('catalog.nothing_selected')]);
        }
        $ids = $models->pluck('id')->all();
        $protected = $entity === 'products' && $input['action'] === 'delete' ? $this->deletion->protectedProducts($ids) : [];
        $images = $entity === 'products' && $input['action'] === 'delete' ? $this->imageSnapshots($ids) : [];
        $references = $entity === 'categories' && $input['action'] === 'delete' ? $this->categoryReferences($ids) : [];
        $blockedCategories = [];
        foreach ($references as $id => $reference) {
            if ($reference['products'] !== [] || array_diff($reference['children'], $ids) !== []) {
                $blockedCategories[$id] = true;
            }
        }
        do {
            $changed = false;
            foreach ($references as $id => $reference) {
                if (! isset($blockedCategories[$id]) && array_intersect($reference['children'], array_keys($blockedCategories)) !== []) {
                    $blockedCategories[$id] = true;
                    $changed = true;
                }
            }
        } while ($changed);
        $rows = [];
        foreach ($models as $model) {
            $reason = $protected[$model->id] ?? null;
            if ($model instanceof Product && $input['action'] === 'active' && $model->requiresQuote()) {
                $reason = __('catalog.price_required');
            }
            if ($model instanceof Category && $input['action'] === 'delete') {
                if (isset($blockedCategories[$model->id])) {
                    $reason = __('catalog.category_in_use');
                }
            }
            $rows[] = ['id' => $model->id, 'name' => $model->trans('name'), 'sku' => $model instanceof Product ? $model->sku : null,
                'references' => $model instanceof Category && $input['action'] === 'delete' ? $references[$model->id] : null, 'before' => $model->getAttributes(), 'images' => $model instanceof Product && $input['action'] === 'delete' ? ($images[$model->id] ?? []) : null, 'reason' => $reason];
        }
        $preview = ['token' => (string) Str::uuid(), 'actor' => $actor, 'entity' => $entity,
            'action' => $input['action'], 'value' => $input['value'] ?? null, 'value_label' => $input['action'] === 'category' ? Category::query()->findOrFail($input['value'])->trans('name') : ($input['value'] ?? null), 'rows' => $rows];
        Cache::put('catalog.bulk.'.$preview['token'], $preview, now()->addMinutes(10));
        $this->audit->log('catalog_bulk_previewed', newValues: ['token' => $preview['token'], 'entity' => $entity, 'action' => $input['action'], 'ids' => $ids]);

        return $preview;
    }

    /** @return array<string, mixed> */
    public function apply(string $token, int $actor): array
    {
        return Cache::lock('catalog.bulk.apply.'.$token, 120)->block(5, function () use ($token, $actor): array {
            $done = AuditLog::query()->where('action', 'catalog_bulk_completed')->where('new_values->token', $token)->first();
            if ($done !== null) {
                abort_unless((int) $done->user_id === $actor, 403);

                return $done->new_values + ['already_applied' => true];
            }
            $preview = Cache::get('catalog.bulk.'.$token);
            abort_if($preview === null, 409, __('catalog.preview_expired'));
            abort_unless($preview['actor'] === $actor, 403);
            $result = DB::transaction(function () use ($preview, $token): array {
                $ids = array_column($preview['rows'], 'id');
                $models = collect($this->records($this->query($preview['entity'], [])->whereKey($ids)->orderBy('id')->lockForUpdate()))->keyBy('id');
                foreach ($preview['rows'] as $row) {
                    if (! isset($models[$row['id']]) || $models[$row['id']]->getAttributes() !== $row['before']) {
                        throw ValidationException::withMessages(['bulk' => __('catalog.preview_changed')]);
                    }
                }
                if ($preview['entity'] === 'products' && $preview['action'] === 'delete') {
                    $protected = $this->deletion->protectedProducts($ids);
                    $images = $this->imageSnapshots($ids);
                    foreach ($preview['rows'] as $row) {
                        if (! $models[$row['id']] instanceof Product || ($protected[$row['id']] ?? null) !== $row['reason'] || ($images[$row['id']] ?? []) !== $row['images']) {
                            throw ValidationException::withMessages(['bulk' => __('catalog.preview_changed')]);
                        }
                    }
                }
                if ($preview['entity'] === 'categories' && $preview['action'] === 'delete') {
                    $references = $this->categoryReferences($ids);
                    foreach ($preview['rows'] as $row) {
                        $category = $models->get($row['id']);
                        if (! $category instanceof Category || $references[$row['id']] !== $row['references']) {
                            throw ValidationException::withMessages(['bulk' => __('catalog.preview_changed')]);
                        }
                    }
                }
                if ($preview['action'] === 'category') {
                    abort_unless(Category::query()->whereKey($preview['value'])->lockForUpdate()->exists(), 409, __('catalog.preview_changed'));
                }
                if ($preview['action'] === 'brand') {
                    abort_unless(ProductBrand::query()->where('name', $preview['value'])->lockForUpdate()->exists(), 409, __('catalog.preview_changed'));
                }
                $results = [];
                $rows = $preview['rows'];
                if ($preview['entity'] === 'categories' && $preview['action'] === 'delete') {
                    usort($rows, fn ($a, $b) => $this->depth($b['id'], $models) <=> $this->depth($a['id'], $models));
                }
                foreach ($rows as $row) {
                    $model = $models[$row['id']];
                    $reason = $row['reason'];
                    if ($model instanceof Category && $preview['action'] === 'delete' && ($model->products()->exists() || $model->children()->exists())) {
                        $reason = __('catalog.category_in_use');
                    }
                    if ($reason === null) {
                        $this->change($model, $preview['action'], $preview['value']);
                    }
                    $results[] = ['id' => $row['id'], 'name' => $row['name'], 'status' => $reason === null ? 'applied' : 'skipped', 'reason' => $reason];
                }
                $result = ['token' => $token, 'entity' => $preview['entity'], 'action' => $preview['action'], 'results' => $results];
                $this->audit->log('catalog_bulk_completed', newValues: $result);

                return $result;
            });

            return $result + ['cleanup_failures' => $this->deletion->cleanupFailures()];
        });
    }

    /**
     * @param  Builder<Product>|Builder<Category>  $query
     * @return list<Product|Category>
     */
    private function records(Builder $query): array
    {
        return $query->get()->all();
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, array{products: list<int>, children: list<int>}>
     */
    private function categoryReferences(array $ids): array
    {
        $references = array_fill_keys($ids, ['products' => [], 'children' => []]);
        foreach (Product::query()->whereIn('category_id', $ids)->orderBy('id')->get(['id', 'category_id']) as $product) {
            $references[$product->category_id]['products'][] = $product->id;
        }
        foreach (Category::query()->whereIn('parent_id', $ids)->orderBy('id')->get(['id', 'parent_id']) as $category) {
            $references[$category->parent_id]['children'][] = $category->id;
        }

        return $references;
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, list<array<string, mixed>>>
     */
    private function imageSnapshots(array $ids): array
    {
        return ProductImage::query()->whereIn('product_id', $ids)->orderBy('id')->get()->groupBy('product_id')
            ->map(fn ($images): array => $images->map->getAttributes()->values()->all())->all();
    }

    private function change(Product|Category $model, string $action, mixed $value): void
    {
        if ($action === 'delete') {
            $model instanceof Product ? $this->deletion->product($model) : $this->deletion->category($model);

            return;
        }
        $before = $model->getAttributes();
        $changes = match ($action) {
            'category' => ['category_id' => (int) $value],
            'brand' => ['brand' => $value],
            default => $model instanceof Product ? ['status' => ProductStatus::from($action)] : ['is_active' => $action === 'active'],
        };
        $model->fill($changes)->save();
        $this->audit->log('catalog_bulk_changed', $model, $before, $model->getAttributes());
    }

    private function depth(int $id, mixed $models): int
    {
        $category = $models->get($id);
        if (! $category instanceof Category) {
            return 0;
        }
        $depth = 0;
        $visited = [];
        while ($category->parent_id !== null && isset($models[$category->parent_id]) && ! isset($visited[$category->id])) {
            $visited[$category->id] = true;
            $category = $models[$category->parent_id];
            $depth++;
        }

        return $depth;
    }
}
