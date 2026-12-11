<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\Product;
use App\Services\CatalogCategories;
use App\Services\CatalogMetadata;
use App\Services\CompanyClients;

class HomeController extends Controller
{
    public function index()
    {
        $featuredProducts = Product::query()
            ->visibleToShoppers()
            ->where('featured', true)
            ->with(['images' => fn ($query) => $query->limit(1), 'category'])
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

        $displayCategory = app(CatalogCategories::class)->active()->firstWhere('slug', 'interactive-displays');

        $displays = $displayCategory
            ? Product::query()->visibleToShoppers()->where('category_id', $displayCategory->id)->with(['images' => fn ($query) => $query->limit(1), 'category'])->latest()->limit(4)->get()
            : collect();

        $clients = app(CompanyClients::class)->visible(homepage: true);

        return view('store.home', compact('featuredProducts', 'featuredPackages', 'categories', 'displays', 'clients'));
    }
}
