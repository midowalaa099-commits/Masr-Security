<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStockException;
use App\Models\Package;
use App\Models\Product;
use App\Services\CartService;
use App\Services\InventoryService;
use App\Services\SystemBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SystemBuilderController extends Controller
{
    public function __construct(private readonly SystemBuilder $builder) {}

    public function show(Request $request): View
    {
        $input = $request->validate($this->rules(required: false));
        $recommendation = isset($input['cameras']) ? $this->recommend($input) : null;

        $packages = Package::query()->visibleToShoppers()->where('featured', true)
            ->with(['items.product.images' => fn ($query) => $query->limit(1)])->latest()->limit(3)->get();

        return view('store.system-builder', [
            'cameraOptions' => $this->builder->cameras(),
            'input' => $input,
            'recommendation' => $recommendation,
            'packages' => $packages,
        ]);
    }

    /**
     * Rebuilds the recommendation from the shopper's choices, so the cart never takes a product list from the browser.
     */
    public function addToCart(Request $request, CartService $cart, InventoryService $inventory): RedirectResponse
    {
        $recommendation = $this->recommend($request->validate($this->rules(required: true)));

        if ($recommendation['lines'] === []) {
            return back()->with('error', __('store.builder_nothing_to_add'));
        }

        try {
            foreach ($recommendation['lines'] as $line) {
                $inventory->assertSufficientStock($line['product'], $line['quantity']);
                $cart->add($line['product'], $line['quantity']);
            }
        } catch (InsufficientStockException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('cart.index')->with('success', __('store.builder_added'));
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function rules(bool $required): array
    {
        return [
            'cameras' => [$required ? 'required' : 'nullable', 'integer', 'min:1', 'max:'.SystemBuilder::MAX_CAMERAS],
            'type' => [$required ? 'required' : 'nullable', Rule::in(['ip', 'analog'])],
            'camera' => ['nullable', 'integer'],
        ];
    }

    /**
     * A chosen camera decides the system type; otherwise the shopper's network/analog choice does.
     *
     * @param  array{cameras: int|string, type?: string|null, camera?: int|string|null}  $input
     * @return array{type: string, lines: list<array{role: string, product: Product, quantity: int, total: string}>, missing: list<string>, total: string}
     */
    private function recommend(array $input): array
    {
        $camera = empty($input['camera']) ? null : Product::query()->visibleToShoppers()->find($input['camera']);
        $type = ($camera ? SystemBuilder::cameraKind(SystemBuilder::modelOf($camera)) : null) ?? $input['type'] ?? 'ip';

        return $this->builder->recommend((int) $input['cameras'], $type, $camera);
    }
}
