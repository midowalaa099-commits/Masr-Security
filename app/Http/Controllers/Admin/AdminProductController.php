<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductBrand;
use App\Models\ProductImage;
use App\Services\AuditLogger;
use App\Services\CatalogBulkActions;
use App\Services\CatalogDeletion;
use App\Services\ProductImageStorage;
use App\Services\UniqueSlugGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class AdminProductController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly ProductImageStorage $images,
        private readonly UniqueSlugGenerator $slugs,
    ) {}

    public function index(Request $request)
    {
        $products = app(CatalogBulkActions::class)->query('products', $request->only(['search', 'status', 'category', 'brand', 'pricing']))
            ->select(['id', 'category_id', 'sku', 'slug', 'name_en', 'name_ar', 'price', 'sale_price', 'status', 'stock_quantity', 'brand', 'created_at'])
            ->with(['category', 'images' => fn ($query) => $query->limit(1)])->latest()->paginate(15)->withQueryString();
        $brands = ProductBrand::query()->orderBy('name')->get();

        $statuses = ProductStatus::cases();
        $categories = Category::query()->orderBy('sort_order')->get();

        return view('admin.products.index', compact('products', 'statuses', 'categories', 'brands'));
    }

    public function create()
    {
        $categories = Category::query()->orderBy('sort_order')->get();
        $brands = ProductBrand::query()->orderBy('name')->get();

        return view('admin.products.create', compact('categories', 'brands'));
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['images', 'specs']);

        $data['slug'] = ($data['slug'] ?? null) ?: $this->slugs->generate($data['sku'], 'product', new Product);
        $data['featured'] = $request->boolean('featured');

        $product = DB::transaction(function () use ($data, $request): Product {
            if (filled($data['category_id'] ?? null)) {
                Category::query()->whereKey($data['category_id'])->lockForUpdate()->firstOrFail();
            }
            $this->lockProductBrandForAssignment($data['brand'] ?? null);
            $product = Product::create($data);

            $this->syncSpecs($product, $request->input('specs', []));

            $this->audit->productCreated($product, $product->only([
                'sku', 'name_ar', 'name_en', 'slug', 'price', 'sale_price', 'stock_quantity', 'status', 'type', 'featured',
            ]));

            $this->images->storeMany($product, $request->file('images', []));

            return $product;
        });

        return redirect()->route('admin.products.edit', $product)->with('success', __('admin.product_created'));
    }

    public function show(Product $product)
    {
        return redirect()->route('admin.products.edit', $product);
    }

    public function edit(Product $product)
    {
        $product->load(['images', 'specs']);

        $categories = Category::query()->orderBy('sort_order')->get();
        $brands = ProductBrand::query()->orderBy('name')->get();

        return view('admin.products.edit', compact('product', 'categories', 'brands'));
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $old = $product->only([
            'price', 'sale_price', 'stock_quantity', 'sku', 'name_ar', 'name_en', 'status', 'featured',
        ]);

        $data = $request->safe()->except(['images', 'specs']);

        $data['slug'] = ($data['slug'] ?? null) ?: $this->slugs->generate($data['sku'], 'product', new Product, $product);
        $data['featured'] = $request->boolean('featured');

        DB::transaction(function () use ($product, $data, $request, $old): void {
            if (filled($data['category_id'] ?? null)) {
                Category::query()->whereKey($data['category_id'])->lockForUpdate()->firstOrFail();
            }
            $this->lockProductBrandForAssignment($data['brand'] ?? null, $product->brand);
            $product->update($data);

            $this->syncSpecs($product, $request->input('specs', []));

            if ((string) $old['price'] !== (string) $product->price || (string) $old['sale_price'] !== (string) $product->sale_price) {
                $this->audit->productPriceChanged($product, (string) $old['price'], (string) $product->price);
            }

            if ((string) $old['stock_quantity'] !== (string) $product->stock_quantity) {
                $this->audit->stockChanged($product, $old['stock_quantity'], $product->stock_quantity);
            }

            $this->audit->productUpdated($product, $old, $product->fresh()->only(array_keys($old)));
            $this->images->storeMany($product, $request->file('images', []));
        });

        return redirect()->route('admin.products.edit', $product)->with('success', __('admin.product_updated'));
    }

    public function destroy(Product $product): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($product): bool {
            $locked = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
            $deletion = app(CatalogDeletion::class);
            if ($deletion->protectedProducts([$locked->id]) !== []) {
                return false;
            }
            $deletion->product($locked);

            return true;
        });
        if (! $deleted) {
            return back()->with('error', __('admin.product_in_use_delete_blocked'));
        }

        return redirect()->route('admin.products.index')->with('success', __('admin.product_deleted'));
    }

    public function storeImage(Request $request, Product $product): RedirectResponse
    {
        $request->validate([
            'image' => ['required_without:images', Rule::prohibitedIf($request->hasFile('images')), 'image', 'mimes:jpeg,png,webp', 'max:3072'],
            'images' => ['required_without:image', 'array', 'min:1', 'max:8'],
            'images.*' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:3072'],
            'illustrative' => ['sometimes', 'boolean'],
            'source_url' => ['nullable', 'url:https', 'max:2048'],
        ]);
        $files = $request->hasFile('image') ? [$request->file('image')] : $request->file('images', []);
        $stored = [];
        try {
            DB::transaction(function () use ($product, $request, $files, &$stored): void {
                $stored = $this->images->storeMany($product, $files, $request->boolean('illustrative'));
                $this->audit->log('product_photos_uploaded', $product, newValues: [
                    'image_ids' => array_map(fn (ProductImage $image): int => $image->id, $stored),
                    'source_url' => $request->input('source_url'), 'illustrative' => $request->boolean('illustrative'),
                ]);
            });
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            $this->images->discardUploads($stored);
            report($exception);

            return back()->withErrors(['images' => __('admin.image_save_failed')]);
        }

        return back()->with('success', __('admin.image_uploaded'));
    }

    public function destroyImage(ProductImage $image): RedirectResponse
    {
        try {
            $this->images->delete($image);
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors(['images' => __('admin.image_save_failed')]);
        }

        return back()->with('success', __('admin.image_deleted'));
    }

    public function reorderImages(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'ids' => ['required', 'array', 'min:1', 'max:8'],
            'ids.*' => ['required', 'integer', 'distinct'],
        ]);
        DB::transaction(function () use ($data): void {
            $product = Product::query()->whereKey($data['product_id'])->lockForUpdate()->firstOrFail();
            $existingIds = $product->images()->pluck('id')->sort()->values()->all();
            $incomingIds = collect($data['ids'])->map(fn ($id): int => (int) $id)->sort()->values()->all();
            if ($existingIds !== $incomingIds) {
                throw ValidationException::withMessages(['ids' => __('admin.image_save_failed')]);
            }
            foreach (array_values($data['ids']) as $index => $id) {
                $product->images()->whereKey($id)->update(['sort_order' => $index]);
            }
            $this->audit->log('product_photos_reordered', $product, newValues: ['image_ids' => $data['ids']]);
        });

        return response()->json(['ok' => true]);
    }

    /**
     * @param  array<int, array{id?: int, key?: string, value_ar?: string, value_en?: string}|null>  $specs
     */
    private function syncSpecs(Product $product, array $specs): void
    {
        $incoming = collect($specs)
            ->filter(fn ($row) => is_array($row))
            ->map(fn ($row) => array_merge([
                'key' => '', 'value_ar' => '', 'value_en' => '', 'id' => null,
            ], $row))
            ->reject(fn ($row) => trim((string) $row['key']) === '')
            ->values()
            ->all();

        $incomingIds = collect($incoming)->pluck('id')->filter()->map(fn ($id) => (int) $id)->all();

        $product->specs()->whereNotIn('id', $incomingIds)->delete();

        foreach ($incoming as $index => $row) {
            if (! empty($row['id'])) {
                $product->specs()->whereKey((int) $row['id'])->update([
                    'spec_key' => trim((string) $row['key']),
                    'spec_value_ar' => $row['value_ar'] ?: null,
                    'spec_value_en' => $row['value_en'] ?: null,
                    'sort_order' => $index,
                ]);
            } else {
                $product->specs()->create([
                    'spec_key' => trim((string) $row['key']),
                    'spec_value_ar' => $row['value_ar'] ?: null,
                    'spec_value_en' => $row['value_en'] ?: null,
                    'sort_order' => $index,
                ]);
            }
        }
    }

    private function lockProductBrandForAssignment(?string $brand, ?string $currentBrand = null): void
    {
        if ($brand === null || $brand === $currentBrand) {
            return;
        }

        $lockedBrand = ProductBrand::query()
            ->where('name', $brand)
            ->lockForUpdate()
            ->first();

        if ($lockedBrand === null) {
            throw ValidationException::withMessages([
                'brand' => __('validation.exists', ['attribute' => __('admin.brand')]),
            ]);
        }
    }
}
