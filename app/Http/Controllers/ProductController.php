<?php

namespace App\Http\Controllers;

use App\Models\Product;

class ProductController extends Controller
{
    public function show(Product $product)
    {
        abort_unless($product->isVisibleToShoppers(), 404);

        $product->load(['images', 'specs', 'category']);

        $related = Product::query()
            ->visibleToShoppers()
            ->where('id', '!=', $product->id)
            ->where('category_id', $product->category_id)
            ->with(['images' => fn ($query) => $query->limit(1), 'headlineSpecs' => fn ($query) => $query->limit(3), 'category'])
            ->latest()
            ->limit(4)
            ->get();

        return view('store.product', compact('product', 'related'));
    }
}
