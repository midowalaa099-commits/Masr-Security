<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Models\Category;
use App\Models\ProductBrand;
use App\Services\AuditLogger;
use App\Services\CatalogBulkActions;
use App\Services\CatalogDeletion;
use App\Services\MediaStorage;
use App\Services\UniqueSlugGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AdminCategoryController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly MediaStorage $media,
        private readonly UniqueSlugGenerator $slugs,
    ) {}

    public function index(Request $request)
    {
        $categories = app(CatalogBulkActions::class)->query('categories', $request->only(['search', 'status']))
            ->withCount('products')->with('parent')->orderBy('sort_order')->paginate(15)->withQueryString();

        $parents = Category::query()->whereNull('parent_id')->orderBy('sort_order')->get();

        return view('admin.categories.index', compact('categories', 'parents'));
    }

    public function create()
    {
        $parents = Category::query()->whereNull('parent_id')->orderBy('sort_order')->get();
        $brands = ProductBrand::query()->orderBy('name')->get();

        return view('admin.categories.create', compact('parents', 'brands'));
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['image', 'brand_ids']);

        if ($request->hasFile('image')) {
            $data['image'] = $this->media->store($request->file('image'), 'categories');
        }

        $slug = $data['slug'] ?? null;
        $data['slug'] = $slug ?: $this->slugs->generate($data['name_en'], 'category', new Category);

        DB::transaction(function () use ($request, $data): void {
            if (filled($data['parent_id'] ?? null)) {
                Category::query()->whereKey($data['parent_id'])->lockForUpdate()->firstOrFail();
            }
            $category = Category::create($data + ['is_active' => $request->boolean('is_active')]);
            $category->brands()->sync($request->validated('brand_ids') ?? []);

            $this->audit->categoryUpdated($category, [], $category->only([
                'name_ar', 'name_en', 'slug', 'parent_id', 'is_active', 'sort_order',
            ]) + ['brand_ids' => $category->brands()->orderBy('product_brands.id')->pluck('product_brands.id')->all()]);
        });

        Cache::forget('storefront.nav.category_ids');

        return redirect()->route('admin.categories.index')->with('success', __('admin.category_created'));
    }

    public function edit(Category $category)
    {
        $category->load('brands');
        $brands = ProductBrand::query()->orderBy('name')->get();
        $parents = Category::query()
            ->whereNull('parent_id')
            ->where('id', '!=', $category->id)
            ->orderBy('sort_order')
            ->get();

        return view('admin.categories.edit', compact('category', 'parents', 'brands'));
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $data = $request->safe()->except(['image', 'remove_image', 'brand_ids']);
        $replacedImage = null;

        if ($request->hasFile('image')) {
            $replacedImage = $category->image;
            $data['image'] = $this->media->store($request->file('image'), 'categories');
        }

        if (! $request->hasFile('image') && $request->boolean('remove_image') && $category->image) {
            $replacedImage = $category->image;
            $data['image'] = null;
        }

        $data['is_active'] = $request->boolean('is_active');

        DB::transaction(function () use ($request, $category, $data): void {
            if (filled($data['parent_id'] ?? null)) {
                Category::query()->whereKey($data['parent_id'])->lockForUpdate()->firstOrFail();
            }
            $lockedCategory = Category::query()->lockForUpdate()->findOrFail($category->id);
            $old = $lockedCategory->only(['name_ar', 'name_en', 'slug', 'parent_id', 'is_active', 'sort_order']);
            $old['brand_ids'] = $lockedCategory->brands()->orderBy('product_brands.id')->pluck('product_brands.id')->all();
            $lockedCategory->update($data);
            if ($request->has('brand_ids')) {
                $lockedCategory->brands()->sync($request->validated('brand_ids') ?? []);
            }
            $new = $lockedCategory->only(['name_ar', 'name_en', 'slug', 'parent_id', 'is_active', 'sort_order']);
            $new['brand_ids'] = $lockedCategory->brands()->orderBy('product_brands.id')->pluck('product_brands.id')->all();
            $this->audit->categoryUpdated($lockedCategory, $old, $new);
        });
        $category->refresh();

        if ($replacedImage !== null && $replacedImage !== $category->image) {
            $this->media->delete($replacedImage);
        }

        Cache::forget('storefront.nav.category_ids');

        return redirect()->route('admin.categories.index')->with('success', __('admin.category_updated'));
    }

    public function destroy(Category $category): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($category): bool {
            $locked = Category::query()->whereKey($category->id)->lockForUpdate()->firstOrFail();
            if ($locked->products()->exists() || $locked->children()->exists()) {
                return false;
            }
            app(CatalogDeletion::class)->category($locked);

            return true;
        });
        if (! $deleted) {
            return back()->with('error', __('catalog.category_in_use'));
        }

        return redirect()->route('admin.categories.index')->with('success', __('admin.category_deleted'));
    }

    public function toggle(Category $category): RedirectResponse
    {
        $category->update(['is_active' => ! $category->is_active]);

        Cache::forget('storefront.nav.category_ids');

        return back()->with('success', __('admin.category_updated'));
    }
}
