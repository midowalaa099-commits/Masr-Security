<?php

namespace App\Http\Controllers;

use App\Http\Requests\QuoteRequestForm;
use App\Models\Package;
use App\Models\Product;
use App\Models\QuoteRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class QuoteRequestController extends Controller
{
    public function create(Request $request)
    {
        $selected = $request->filled('product')
            ? Product::query()->visibleToShoppers()->where('slug', $request->query('product'))->firstOrFail()
            : ($request->filled('package')
                ? Package::query()->visibleToShoppers()->where('slug', $request->query('package'))->firstOrFail()
                : null);
        $quoteMessage = $selected === null ? '' : __('store.quote_for', ['name' => $selected->purchasableName(), 'code' => $selected instanceof Product ? $selected->sku : $selected->slug]);

        return view('store.quote', compact('quoteMessage'));
    }

    public function store(QuoteRequestForm $request): RedirectResponse
    {
        QuoteRequest::create($request->validated());

        return redirect()
            ->route('quote.create')
            ->with('success', __('store.quote_submitted'));
    }
}
