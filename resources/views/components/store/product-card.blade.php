@props(['product', 'showAddToCart' => true, 'priority' => false])

@php
    $href = route('products.show', $product);
@endphp

<div class="ui-panel flex flex-col overflow-hidden">
    {{-- Hardware photos often carry labels and dimension drawings, so they are fitted, never cropped. --}}
    <a href="{{ $href }}" class="block aspect-[4/3] overflow-hidden border-b border-slate-100 bg-white p-4">
        @if ($product->firstImageUrl())
            <x-store.image :src="$product->firstImageUrl()" :alt="$product->trans('name')" :priority="$priority" sizes="(min-width: 1280px) 25vw, (min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw"
                class="h-full w-full object-contain" />
        @else
            <div class="flex h-full w-full items-center justify-center text-slate-300">
                <svg class="h-12 w-12" fill="none" stroke="currentColor" stroke-width="1.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" /></svg>
            </div>
        @endif
    </a>

    <div class="flex flex-1 flex-col p-4">
        @if ($product->category)
            <p class="text-xs text-slate-500">{{ $product->category->trans('name') }}</p>
        @endif
        <a href="{{ $href }}" class="mt-1 line-clamp-2 text-sm leading-6 font-semibold text-slate-900 hover:text-brand-700">
            {{ $product->trans('name') }}
        </a>
        @if ($product->firstImageIsIllustrative())
            <p class="mt-1 text-xs text-slate-500">{{ __('store.illustrative_photo') }}</p>
        @endif
        {{-- Buyers compare hardware by its headline specs, so the first few show as chips. --}}
        @if ($product->relationLoaded('headlineSpecs') && $product->headlineSpecs->isNotEmpty())
            <ul class="mt-2 flex flex-wrap gap-1.5">
                @foreach ($product->headlineSpecs->take(3) as $spec)
                    <li class="max-w-full truncate rounded-md bg-brand-50 px-2 py-0.5 text-[0.6875rem] font-medium text-brand-800 ring-1 ring-brand-100" title="{{ __($spec->spec_key) }}">{{ $spec->value() }}</li>
                @endforeach
            </ul>
        @endif

        <div class="mt-auto pt-4"><div class="flex items-end justify-between gap-3 border-t border-slate-100 pt-3">
            <div class="flex min-w-0 flex-col">
                <span class="text-base font-semibold text-brand-800 tabular-nums">{{ $product->requiresQuote() ? __('store.quote_price') : money($product->displayPrice()) }}</span>
                @if ($product->isOnSale())
                    <span class="text-xs text-slate-400 tabular-nums line-through">{{ money($product->originalPrice()) }}</span>
                @endif
            </div>

            @if ($showAddToCart && $product->isAvailable())
                <form method="POST" action="{{ route('cart.add') }}">
                    @csrf
                    <input type="hidden" name="type" value="product">
                    <input type="hidden" name="cartable" value="{{ $product->id }}">
                    <input type="hidden" name="quantity" value="1">
                    <button type="submit" class="ui-button-primary min-w-11 px-4 text-sm" aria-label="{{ __('store.add_to_cart') }}">
                        <svg class="h-4 w-4 sm:hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                        <span class="hidden sm:inline">{{ __('store.add_to_cart') }}</span>
                    </button>
                </form>
            @elseif ($product->requiresQuote())
                <a href="{{ route('quote.create', ['product' => $product->slug]) }}" class="rounded-lg border border-brand-200 px-3 py-2 text-sm font-semibold text-brand-700">{{ __('store.quote_price') }}</a>
            @endif
        </div></div>
    </div>
</div>
