@props(['package', 'showAddToCart' => true, 'priority' => false])

@php
    $href = route('packages.show', $package);
@endphp

<div class="ui-panel group flex flex-col overflow-hidden transition duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-slate-900/10">
    <a href="{{ $href }}" class="relative block aspect-[4/3] overflow-hidden bg-slate-100">
        @if ($package->firstImageUrl())
            <x-store.image :src="$package->firstImageUrl()" :alt="$package->trans('name')" :priority="$priority" sizes="(min-width: 1280px) 25vw, (min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw"
                class="h-full w-full object-cover transition duration-300 group-hover:scale-105" />
        @else
            <div class="flex h-full w-full items-center justify-center bg-gradient-to-br from-brand-700 to-navy-950">
                <svg class="h-14 w-14 text-white/60" fill="none" stroke="currentColor" stroke-width="1.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M3.75 5.25a75 75 0 0016.5 0m-16.5 0A11.985 11.985 0 013.75 12c0 .923.076 1.826.22 2.708M20.25 5.25A11.985 11.985 0 0120.25 12c0 5.592-3.824 10.29-9 11.622-5.176-1.332-9-6.03-9-11.622 0-1.31.21-2.571.598-3.751" /></svg>
            </div>
        @endif

        @if ($package->firstImageIsIllustrative())
            <span class="absolute bottom-2 start-2 rounded bg-white/95 px-2 py-1 text-xs text-slate-600">{{ __('store.illustrative_photo') }}</span>
        @endif

        @if ($package->items->isNotEmpty())
            <span class="absolute start-3 top-3 inline-flex items-center gap-1 rounded-full bg-white/95 px-2.5 py-1 text-[11px] font-bold text-slate-700 shadow">
                <svg class="h-3 w-3 text-brand-600" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                {{ $package->items_count ?? $package->items->count() }} {{ __('admin.component_count') }}
            </span>
        @endif

    </a>

    <div class="flex flex-1 flex-col p-4">
        <a href="{{ $href }}" class="line-clamp-2 text-sm font-bold leading-6 text-slate-900 transition hover:text-brand-700">
            {{ $package->trans('name') }}
        </a>

        <div class="mt-2">
            @if ($package->useComponentPricing() && ! $package->requiresQuote() && $package->discount_amount > 0)
                <span class="inline-flex w-fit rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-700">{{ __('store.pkg_savings') }}: {{ money($package->discount_amount) }}</span>
            @endif
        </div>

        <div class="mt-auto flex items-end justify-between gap-2 pt-3">
            <div class="flex flex-col">
                <span class="text-lg font-bold text-brand-800">{{ $package->requiresQuote() ? __('store.quote_price') : money($package->displayPrice()) }}</span>
                @if (! $package->requiresQuote())
                <span class="text-xs font-semibold text-emerald-700">{{ __('store.free_shipping') }}</span>
                @endif
            </div>

            @if ($showAddToCart && $package->isAvailable())
                <form method="POST" action="{{ route('cart.add') }}">
                    @csrf
                    <input type="hidden" name="type" value="package">
                    <input type="hidden" name="cartable" value="{{ $package->id }}">
                    <input type="hidden" name="quantity" value="1">
                    <button type="submit" class="ui-button-primary min-w-11 px-3 text-sm"
                            aria-label="{{ __('store.add_to_cart') }}">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                        <span class="hidden sm:inline">{{ __('store.add_to_cart') }}</span>
                    </button>
                </form>
            @elseif ($package->requiresQuote())
                <a href="{{ route('quote.create', ['package' => $package->slug]) }}" class="rounded-lg border border-brand-200 px-3 py-2 text-sm font-semibold text-brand-700">{{ __('store.quote_price') }}</a>
            @endif
        </div>
    </div>
</div>
