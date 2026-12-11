<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\CatalogCategories;

class CategoryController extends Controller
{
    public function show(Category $category)
    {
        abort_unless(app(CatalogCategories::class)->active()->contains('id', $category->id), 404);

        $ids = app(CatalogCategories::class)->descendants($category->id);

        $products = Product::query()
            ->visibleToShoppers()
            ->whereIn('category_id', $ids)
            ->with(['images' => fn ($query) => $query->limit(1), 'headlineSpecs' => fn ($query) => $query->limit(3), 'category'])
            ->latest()
            ->paginate(12);

        return view('store.category', compact('category', 'products', 'ids'));
    }
}
