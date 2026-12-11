<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
    <h2 class="text-lg font-semibold text-slate-900">{{ $selectedCategory?->trans('name') ?? $sections[$section] }}</h2>
    <p class="text-sm text-slate-500">{{ __('store.showing_results', ['count' => number_format($products->total())]) }}</p>
</div>
@if ($products->isEmpty())
    <div class="rounded-md border border-dashed border-slate-300 bg-white px-4 py-12 text-center">
        <h3 class="text-lg font-semibold text-slate-900">{{ __('store.no_products') }}</h3><p class="mt-2 text-sm text-slate-500">{{ __('store.no_products_help') }}</p>
        <a data-shop-link href="{{ route('shop', ['section' => $section]) }}" class="ui-button-primary mt-4">{{ __('store.clear_filters') }}</a>
    </div>
@else
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        @foreach ($products as $product)<x-store.product-card :product="$product" :priority="$loop->first" />@endforeach
    </div>
    @if($products->hasPages())<div data-shop-pagination class="mt-8">{{ $products->links('store.pagination') }}</div>@endif
@endif
