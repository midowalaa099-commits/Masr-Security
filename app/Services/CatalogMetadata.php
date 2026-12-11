<?php

namespace App\Services;

use App\Models\Category;
use App\Models\ProductBrand;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

/** Shared metadata only; purchasing prices are always read from current product rows. */
class CatalogMetadata
{
    /** @return Collection<int, ProductBrand> */
    public function brands(): Collection
    {
        return ProductBrand::hydrate(Cache::memo()->remember('catalog.brands.v1', 300, fn (): array => ProductBrand::query()->orderBy('id')->get()->map->getAttributes()->all()));
    }

    /** @return Collection<int, Category> */
    public function homeCategories(): Collection
    {
        $rows = Cache::memo()->remember('catalog.home-categories.v1', 300, fn (): array => Category::query()->whereIn('id', app(CatalogCategories::class)->active()->modelKeys())->withCount(['products' => fn ($query) => $query->visibleToShoppers()])->orderBy('sort_order')->get()->map->getAttributes()->all());
        $categories = Category::hydrate($rows);
        $groups = $categories->groupBy('parent_id');
        foreach ($categories as $category) {
            $category->setRelation('children', $groups->get($category->id, new Collection));
        }

        return $categories->whereNull('parent_id');
    }

    public static function forget(): void
    {
        Cache::memo()->forget('catalog.brands.v1');
        Cache::memo()->forget('catalog.home-categories.v1');
    }
}
