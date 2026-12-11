<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Package;
use App\Models\Product;
use App\Services\CatalogCategories;
use App\Services\CatalogMetadata;
use App\Services\CompanyClients;
use Illuminate\Support\Collection;

class HomeController extends Controller
{
    public function index()
    {
        $featuredProducts = Product::query()
            ->visibleToShoppers()
            ->where('featured', true)
            ->with(['images' => fn ($query) => $query->limit(1), 'headlineSpecs' => fn ($query) => $query->limit(3), 'category'])
            ->latest()
            ->limit(8)
            ->get();

        $featuredPackages = Package::query()
            ->visibleToShoppers()
            ->where('featured', true)
            ->with(['items.product.images' => fn ($query) => $query->limit(1)])
            ->latest()
            ->limit(3)
            ->get();

        $categories = app(CatalogMetadata::class)->homeCategories();
        $categoryPhotos = $this->categoryPhotos($categories);

        $displayCategory = app(CatalogCategories::class)->active()->firstWhere('slug', 'interactive-displays');

        $displays = $displayCategory
            ? Product::query()->visibleToShoppers()->where('category_id', $displayCategory->id)->with(['images' => fn ($query) => $query->limit(1), 'headlineSpecs' => fn ($query) => $query->limit(3), 'category'])->latest()->limit(4)->get()
            : collect();

        $clients = app(CompanyClients::class)->visible(homepage: true);

        return view('store.home', compact('featuredProducts', 'featuredPackages', 'categories', 'categoryPhotos', 'displays', 'clients'));
    }

    /**
     * A product photo for each home category tile without its own image, taken from the category or its subcategories.
     *
     * @param  Collection<int, Category>  $categories
     * @return array<int, string>
     */
    private function categoryPhotos(Collection $categories): array
    {
        $treeIds = [];
        foreach ($categories->whereNull('image') as $category) {
            $pending = [$category];
            while ($node = array_pop($pending)) {
                $treeIds[$category->id][] = $node->id;
                array_push($pending, ...$node->children->all());
            }
        }

        if ($treeIds === []) {
            return [];
        }

        // One photographed product per category id, then one image each: two queries however many tiles there are.
        $productIds = Product::query()->visibleToShoppers()->whereHas('images')
            ->whereIn('category_id', array_merge(...array_values($treeIds)))
            ->selectRaw('category_id, MIN(id) as product_id')->groupBy('category_id')
            ->pluck('product_id', 'category_id');
        $urls = Product::query()->whereKey($productIds->values())->with(['images' => fn ($query) => $query->limit(1)])->get()
            ->mapWithKeys(fn (Product $product): array => [$product->category_id => $product->firstImageUrl()]);

        $photos = [];
        foreach ($treeIds as $tileId => $ids) {
            $url = collect($ids)->map(fn (int $id): ?string => $urls[$id] ?? null)->filter()->first();
            if ($url !== null) {
                $photos[$tileId] = $url;
            }
        }

        return $photos;
    }
}
