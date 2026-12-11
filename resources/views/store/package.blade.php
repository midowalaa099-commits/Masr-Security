<x-store.layout>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">

        <nav class="text-xs text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-brand-600">{{ __('store.home') }}</a>
            <span class="mx-1.5">/</span>
            <a href="{{ route('packages.index') }}" class="hover:text-brand-600">{{ __('store.featured_packages') }}</a>
        </nav>

        <div class="mt-6 grid grid-cols-1 gap-10 lg:grid-cols-2">
            <!-- Cover -->
            <div class="min-w-0">
                <div class="overflow-hidden rounded-md border border-slate-200 bg-navy-950">
                    @if ($package->firstImageUrl())
                        <x-store.image :src="$package->firstImageUrl()" :alt="$package->trans('name')" :priority="true" sizes="(min-width: 1024px) 50vw, 100vw" class="aspect-[4/3] w-full object-cover" />
                    @else
                        <div class="flex aspect-[4/3] w-full items-center justify-center">
                            <svg class="h-24 w-24 text-white/50" fill="none" stroke="currentColor" stroke-width="1" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M3.75 5.25a75 75 0 0016.5 0m-16.5 0A11.985 11.985 0 013.75 12c0 .923.076 1.826.22 2.708M20.25 5.25A11.985 11.985 0 0120.25 12c0 5.592-3.824 10.29-9 11.622-5.176-1.332-9-6.03-9-11.622 0-1.31.21-2.571.598-3.751" /></svg>
                        </div>
                    @endif
                </div>

                @if ($package->firstImageIsIllustrative())
                    <p class="mt-2 text-sm text-slate-500">{{ __('store.illustrative_photo') }}</p>
                @endif
            </div>

            <!-- Summary -->
            @php($showsSavings = $package->useComponentPricing() && $package->discount_amount > 0)
            <div class="min-w-0">
                <h1 class="text-2xl leading-tight font-semibold text-slate-900 sm:text-3xl [&:lang(ar)]:leading-snug">{{ $package->trans('name') }}</h1>

                <div class="mt-5 flex flex-wrap items-baseline gap-x-3 gap-y-1">
                    <span class="text-3xl font-semibold text-brand-800 tabular-nums">{{ money($package->displayPrice()) }}</span>
                    @if ($showsSavings)
                        <span class="text-base text-slate-400 tabular-nums line-through">{{ money($package->componentsTotal()) }}</span>
                        <span class="text-sm font-medium text-emerald-700">{{ __('store.savings') }} {{ money($package->discount_amount) }}</span>
                    @endif
                </div>
                <p class="mt-1 text-sm text-slate-500">{{ __('store.free_shipping') }}</p>

                @if ($package->trans('description'))
                    <p class="mt-6 max-w-[65ch] leading-relaxed whitespace-pre-line text-slate-700">{{ $package->trans('description') }}</p>
                @endif

                <form method="POST" action="{{ route('cart.add') }}" x-data="{ qty: 1 }" class="mt-7">
                    @csrf
                    <input type="hidden" name="type" value="package">
                    <input type="hidden" name="cartable" value="{{ $package->id }}">

                    <div class="flex flex-wrap items-stretch gap-3">
                        <div class="inline-flex items-center rounded-lg border border-slate-300 bg-white">
                            <button type="button" @click="qty = Math.max(1, qty - 1)" class="min-h-12 px-3.5 text-slate-500 hover:text-slate-900" aria-label="{{ __('store.decrease_quantity') }}">−</button>
                            <input type="number" x-model.number="qty" name="quantity" min="1" aria-label="{{ __('store.quantity') }}"
                                class="w-14 rounded-none border-0 border-x border-slate-200 py-2 text-center text-sm font-medium text-slate-900 tabular-nums">
                            <button type="button" @click="qty++" class="min-h-12 px-3.5 text-slate-500 hover:text-slate-900" aria-label="{{ __('store.increase_quantity') }}">+</button>
                        </div>

                        <button type="submit" class="inline-flex min-h-12 flex-1 items-center justify-center rounded-lg bg-brand-700 px-8 text-sm font-semibold text-white transition-colors hover:bg-brand-800 sm:flex-none">
                            {{ __('store.add_to_cart') }}
                        </button>
                    </div>
                </form>

                <x-store.trust-facts class="mt-8" />

                <!-- Packing list -->
                @if ($package->items->isNotEmpty())
                    <section class="mt-10">
                        <h2 class="text-lg font-semibold text-slate-900">{{ __('store.included_components') }}</h2>

                        <ul class="mt-3 border-t border-slate-900/80 text-sm">
                            @foreach ($package->items as $item)
                                <li class="flex items-baseline gap-3 border-b border-slate-200 py-3">
                                    <span class="w-8 shrink-0 font-semibold text-slate-900 tabular-nums">{{ $item->quantity }}×</span>
                                    <div class="min-w-0 flex-1">
                                        @if ($item->product && $item->product->isActive())
                                            <a href="{{ route('products.show', $item->product) }}" class="font-medium text-slate-900 hover:text-brand-700">{{ $item->product->trans('name') }}</a>
                                        @else
                                            <span class="font-medium text-slate-900">{{ $item->product?->trans('name') ?? '—' }}</span>
                                        @endif
                                        @if ($item->product?->model_number || $item->product?->sku)
                                            <p class="mt-0.5 text-xs text-slate-500"><bdi dir="ltr">{{ $item->product->model_number ?: $item->product->sku }}</bdi></p>
                                        @endif
                                    </div>
                                    @if ($item->product)
                                        <span class="shrink-0 text-slate-700 tabular-nums">{{ money($item->lineTotal()) }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>

                        @if ($showsSavings)
                            {{-- The package price is the components total minus the package savings; show the sum so buyers can check it. --}}
                            <dl class="mt-3 space-y-1.5 text-sm tabular-nums">
                                <div class="flex justify-between gap-4 text-slate-600">
                                    <dt>{{ __('store.components_total') }}</dt>
                                    <dd>{{ money($package->componentsTotal()) }}</dd>
                                </div>
                                <div class="flex justify-between gap-4 text-emerald-700">
                                    <dt>{{ __('store.pkg_savings') }}</dt>
                                    <dd dir="ltr">−{{ money($package->discount_amount) }}</dd>
                                </div>
                                <div class="flex justify-between gap-4 border-t border-slate-200 pt-2 text-base font-semibold text-slate-900">
                                    <dt>{{ __('store.package_price') }}</dt>
                                    <dd>{{ money($package->displayPrice()) }}</dd>
                                </div>
                            </dl>
                        @endif
                    </section>
                @endif
            </div>
        </div>
    </div>

    <x-store.company-support />
</x-store.layout>
