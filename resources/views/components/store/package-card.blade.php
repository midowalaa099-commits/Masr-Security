@props(['package', 'showAddToCart' => true, 'priority' => false])

@php
    $href = route('packages.show', $package);
    $packingList = $package->items->filter(fn ($item) => $item->product !== null);
@endphp

<div class="ui-panel flex flex-col overflow-hidden">
    <a href="{{ $href }}" class="relative block aspect-[4/3] overflow-hidden bg-slate-100">
        @if ($package->firstImageUrl())
            <x-store.image :src="$package->firstImageUrl()" :alt="$package->trans('name')" :priority="$priority" sizes="(min-width: 1280px) 25vw, (min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw"
                class="h-full w-full object-cover" />
        @else
            <div class="flex h-full w-full items-center justify-center bg-navy-950">
                <svg class="h-14 w-14 text-white/50" fill="none" stroke="currentColor" stroke-width="1.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M3.75 5.25a75 75 0 0016.5 0m-16.5 0A11.985 11.985 0 013.75 12c0 .923.076 1.826.22 2.708M20.25 5.25A11.985 11.985 0 0120.25 12c0 5.592-3.824 10.29-9 11.622-5.176-1.332-9-6.03-9-11.622 0-1.31.21-2.571.598-3.751" /></svg>
            </div>
        @endif

        @if ($package->firstImageIsIllustrative())
            <span class="absolute bottom-2 start-2 rounded bg-white/95 px-2 py-1 text-xs text-slate-600">{{ __('store.illustrative_photo') }}</span>
        @endif
    </a>

    <div class="flex flex-1 flex-col p-5">
        <a href="{{ $href }}" class="text-base leading-snug font-semibold text-slate-900 hover:text-brand-700">
            {{ $package->trans('name') }}
        </a>

        @if ($packingList->isNotEmpty())
            {{-- Packing list: what is actually in the box, so systems can be compared at a glance. --}}
            <ul class="mt-3 space-y-1 text-sm text-slate-600">
                @foreach ($packingList->take(4) as $item)
                    <li class="flex gap-2">
                        <span class="w-7 shrink-0 font-medium text-slate-900 tabular-nums">{{ $item->quantity }}×</span>
                        <span class="min-w-0 truncate">{{ $item->product->trans('name') }}</span>
                    </li>
                @endforeach
                @if ($packingList->count() > 4)
                    <li class="ps-9 text-slate-500">{{ __('store.more_items', ['count' => $packingList->count() - 4]) }}</li>
                @endif
            </ul>
        @endif

        <div class="mt-auto pt-5"><div class="flex items-end justify-between gap-3 border-t border-slate-100 pt-4">
            <div class="flex flex-col">
                <span class="text-lg font-semibold text-brand-800 tabular-nums">{{ $package->requiresQuote() ? __('store.quote_price') : money($package->displayPrice()) }}</span>
                @if ($package->useComponentPricing() && ! $package->requiresQuote() && $package->discount_amount > 0)
                    <span class="text-xs font-medium text-emerald-700">{{ __('store.savings') }} {{ money($package->discount_amount) }}</span>
                @endif
            </div>

            @if ($showAddToCart && $package->isAvailable())
                <form method="POST" action="{{ route('cart.add') }}">
                    @csrf
                    <input type="hidden" name="type" value="package">
                    <input type="hidden" name="cartable" value="{{ $package->id }}">
                    <input type="hidden" name="quantity" value="1">
                    <button type="submit" class="ui-button-primary min-w-11 px-4 text-sm" aria-label="{{ __('store.add_to_cart') }}">
                        <svg class="h-4 w-4 sm:hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                        <span class="hidden sm:inline">{{ __('store.add_to_cart') }}</span>
                    </button>
                </form>
            @elseif ($package->requiresQuote())
                <a href="{{ route('quote.create', ['package' => $package->slug]) }}" class="rounded-lg border border-brand-200 px-3 py-2 text-sm font-semibold text-brand-700">{{ __('store.quote_price') }}</a>
            @endif
        </div></div>
    </div>
</div>
