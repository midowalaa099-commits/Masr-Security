<?php

namespace App\Http\Controllers;

use App\Models\Package;

class PackageController extends Controller
{
    public function index()
    {
        $packages = Package::query()
            ->visibleToShoppers()
            ->with(['items.product.images' => fn ($query) => $query->limit(1)])
            ->latest()
            ->paginate(9);

        return view('store.packages', compact('packages'));
    }

    public function show(Package $package)
    {
        abort_unless($package->isAvailable(), 404);

        $package->load(['items.product.images' => fn ($query) => $query->limit(1)]);

        return view('store.package', compact('package'));
    }
}
