<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductBrand;
use App\Services\CatalogCategories;
use App\Services\CatalogMetadata;
use App\Services\SpecFacets;
use App\Support\CatalogSection;
use App\Support\SearchPattern;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class ShopController extends Controller
{
    public function index(Request $request, CatalogCategories $catalogCategories): Response|JsonResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'integer'], 'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'], 'sort' => ['nullable', Rule::in(['newest', 'price_asc', 'price_desc', 'name'])],
            'page' => ['nullable', 'integer', 'min:1'],
            'spec' => ['nullable', 'array:'.implode(',', SpecFacets::FACETS)], 'spec.*' => ['nullable', 'string', 'max:100'],
        ]);
        $allCategories = $catalogCategories->active();
        $categoryGroups = $allCategories->groupBy('parent_id');
        $categories = $categoryGroups->get('', collect());
        $brands = app(CatalogMetadata::class)->brands();
        $sections = CatalogSection::options($brands);
        $section = CatalogSection::normalize($request->query('section'), $sections);
        $selectedBrand = $brands->first(fn (ProductBrand $brand): bool => CatalogSection::key($brand) === $section);

        $query = Product::query()
            ->select(['id', 'category_id', 'sku', 'slug', 'name_en', 'name_ar', 'price', 'sale_price', 'status'])
            ->with(['images' => fn ($query) => $query->limit(1), 'headlineSpecs' => fn ($query) => $query->limit(3), 'category'])
            ->visibleToShoppers();

        CatalogSection::apply($query, $selectedBrand);

        if ($section !== 'all') {
            $relevantIds = (clone $query)->select('category_id')->reorder()->distinct()->pluck('category_id')->filter()->all();
            $assignedIds = $selectedBrand->categories()->pluck('categories.id');
            foreach ($assignedIds as $assignedId) {
                if ($allCategories->contains('id', $assignedId)) {
                    $relevantIds = array_merge($relevantIds, $this->collectCategoryIds((int) $assignedId, $categoryGroups));
                }
            }
            foreach ($relevantIds as $id) {
                $ancestor = $allCategories->firstWhere('id', $id);
                $visited = [];
                while ($ancestor && ! in_array($ancestor->id, $visited, true)) {
                    $visited[] = $ancestor->id;
                    $relevantIds[] = $ancestor->id;
                    $ancestor = $allCategories->firstWhere('id', $ancestor->parent_id);
                }
            }
            $visibleCategories = $allCategories->whereIn('id', $relevantIds);
            $categoryGroups = $visibleCategories->groupBy('parent_id');
            $categories = $categoryGroups->get('', collect());
        }

        if ($search = trim((string) $request->query('q'))) {
            $search = SearchPattern::contains($search);
            $query->where(function ($q) use ($search) {
                $q->whereLike('name_en', $search, caseSensitive: false)
                    ->orWhereLike('name_ar', $search, caseSensitive: false)
                    ->orWhereLike('sku', $search, caseSensitive: false)
                    ->orWhereLike('model_number', $search, caseSensitive: false);
            });
        }

        if ($categoryId = (int) $request->query('category')) {
            $ids = $allCategories->contains('id', $categoryId)
                ? $this->collectCategoryIds($categoryId, $categoryGroups)
                : [];
            $query->whereIn('category_id', $ids);
        }

        $minPrice = $request->filled('min_price') ? (float) $request->query('min_price') : null;
        $maxPrice = $request->filled('max_price') ? (float) $request->query('max_price') : null;

        $effectivePrice = 'CASE WHEN sale_price > 0 AND sale_price < price THEN sale_price ELSE price END';
        if ($minPrice !== null) {
            $query->whereRaw("($effectivePrice) >= CAST(? AS DECIMAL(12, 2))", [$minPrice]);
        }
        if ($maxPrice !== null) {
            $query->whereRaw("($effectivePrice) <= CAST(? AS DECIMAL(12, 2))", [$maxPrice]);
        }

        $specFilters = (array) $request->query('spec', []);
        $facets = app(SpecFacets::class)->apply($query, $specFilters);

        $sort = $request->query('sort', 'newest');

        switch ($sort) {
            case 'price_asc':
                $query->orderByRaw("($effectivePrice) ASC");
                break;
            case 'price_desc':
                $query->orderByRaw("($effectivePrice) DESC");
                break;
            case 'name':
                $column = app()->getLocale() === 'ar' ? 'name_ar' : 'name_en';
                $query->orderBy($column);
                break;
            default:
                $query->latest();
        }

        $products = $query->orderBy('id')->paginate(12)->withQueryString();

        $expandedCategoryIds = [];
        $selectedCategory = $allCategories->firstWhere('id', (int) $request->query('category'));
        while ($selectedCategory && ! in_array($selectedCategory->id, $expandedCategoryIds, true)) {
            $expandedCategoryIds[] = $selectedCategory->id;
            $selectedCategory = $allCategories->firstWhere('id', $selectedCategory->parent_id);
        }

        $selectedCategory = $allCategories->firstWhere('id', (int) $request->query('category'));
        $rootCategory = $expandedCategoryIds !== [] ? $allCategories->firstWhere('id', end($expandedCategoryIds)) : null;
        $data = compact('products', 'categories', 'categoryGroups', 'expandedCategoryIds', 'selectedCategory', 'rootCategory', 'section', 'sections', 'facets', 'specFilters');
        if ($request->expectsJson()) {
            return response()->json([
                'controls' => view('store.shop-controls', $data)->render(),
                'results' => view('store.shop-results', $data)->render(),
            ])->header('Cache-Control', 'private, no-store')->header('Vary', 'Accept');
        }

        return response()->view('store.shop', $data)->header('Vary', 'Accept');
    }

    /** @return list<int> */
    private function collectCategoryIds(int $categoryId, Collection $categoryGroups): array
    {
        $ids = [];
        $pending = [$categoryId];
        while ($pending !== []) {
            $id = array_pop($pending);
            if (in_array($id, $ids, true)) {
                continue;
            }
            $ids[] = $id;
            foreach ($categoryGroups->get($id, collect()) as $child) {
                $pending[] = $child->id;
            }
        }

        return $ids;
    }
}
