<x-store.layout>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">

        <nav class="text-xs text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-brand-600">{{ __('store.home') }}</a>
            <span class="mx-1.5">/</span>
            <a href="{{ route('shop') }}" class="hover:text-brand-600">{{ __('store.shop') }}</a>
            @if ($product->category)
                <span class="mx-1.5">/</span>
                <a href="{{ route('categories.show', $product->category) }}" class="hover:text-brand-600">{{ $product->category->trans('name') }}</a>
            @endif
        </nav>

        <div class="mt-6 grid grid-cols-1 gap-10 lg:grid-cols-2">
            <!-- Gallery -->
            @php($galleryImages = $product->images->map(fn ($image) => app(\App\Services\MediaVariants::class)->attributes($image->url, 960) + ['illustrative' => $image->isIllustrative()])->values())
            <div x-data="{ active: 0, images: {{ Illuminate\Support\Js::from($galleryImages) }} }">
                <div class="overflow-hidden rounded-md border border-slate-200 bg-white">
                    @if ($product->images->isNotEmpty())
                        <x-store.image :src="$product->images->first()->url" x-bind:src="images[active].src" x-bind:srcset="images[active].srcset" x-bind:width="images[active].width" x-bind:height="images[active].height" sizes="(min-width: 1024px) 50vw, 100vw" :alt="$product->trans('name')"
                            :priority="true" class="aspect-[4/3] w-full object-contain" />
                        <p x-cloak x-show="images[active].illustrative" class="px-4 py-2 text-sm text-slate-600">{{ __('store.illustrative_photo') }}</p>
                    @elseif ($product->firstImageUrl())
                        <x-store.image :src="$product->firstImageUrl()" :alt="$product->trans('name')"
                            class="aspect-[4/3] w-full object-contain" />
                    @else
                        <div class="flex aspect-[4/3] w-full items-center justify-center bg-slate-100 text-slate-300">
                            <svg class="h-20 w-20" fill="none" stroke="currentColor" stroke-width="1.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" /></svg>
                        </div>
                    @endif
                </div>

                @if ($product->images->count() > 1)
                    <div class="mt-4 grid grid-cols-5 gap-3">
                        @foreach ($product->images as $index => $image)
                            <x-store.image :src="$image->url" width="160" height="120" sizes="20vw" @click="active = {{ $index }}" :alt="$product->trans('name')"
                                :class="active === {{ $index }} ? 'border-brand-600' : 'border-transparent hover:border-slate-300'"
                                class="cursor-pointer rounded-lg border-2 object-cover transition aspect-[4/3]" />
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Summary -->
            <div class="min-w-0">
                <h1 class="text-2xl leading-tight font-semibold text-slate-900 sm:text-3xl [&:lang(ar)]:leading-snug">{{ $product->trans('name') }}</h1>

                @php($nameplate = array_filter([
                    __('store.brand') => $product->brand,
                    __('store.model') => $product->model_number,
                    __('store.sku') => $product->sku,
                ]))
                @if ($nameplate)
                    {{-- Nameplate: the identifiers printed on the device itself, which installers search by. --}}
                    <dl class="mt-4 inline-flex max-w-full flex-wrap rounded-md border border-slate-300 bg-white text-sm">
                        @foreach ($nameplate as $label => $value)
                            <div class="min-w-0 px-4 py-2.5 not-first:border-s not-first:border-slate-200">
                                <dt class="text-xs text-slate-500">{{ $label }}</dt>
                                <dd class="mt-0.5 font-medium break-all text-slate-900 tabular-nums" dir="ltr">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif

                <div class="mt-6 flex flex-wrap items-baseline gap-x-3 gap-y-1">
                    <span class="text-3xl font-semibold text-brand-800 tabular-nums">{{ money($product->displayPrice()) }}</span>
                    @if ($product->isOnSale())
                        <span class="text-base text-slate-400 tabular-nums line-through">{{ money($product->originalPrice()) }}</span>
                        <span class="text-sm font-medium text-emerald-700">{{ __('store.savings') }} {{ money($product->originalPrice() - $product->displayPrice()) }}</span>
                    @endif
                </div>
                <p class="mt-1 text-sm text-slate-500">{{ __('store.free_shipping') }}</p>

                @if ($product->trans('description'))
                    <p class="mt-6 max-w-[65ch] leading-relaxed whitespace-pre-line text-slate-700">{{ $product->trans('description') }}</p>
                @endif

                <form method="POST" action="{{ route('cart.add') }}" x-data="{ qty: 1 }" class="mt-8">
                    @csrf
                    <input type="hidden" name="type" value="product">
                    <input type="hidden" name="cartable" value="{{ $product->id }}">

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
            </div>
        </div>

        <!-- Specifications -->
        {{-- Skip spec rows that only repeat the model number already shown in the nameplate. --}}
        @php($specs = $product->specs->reject(fn ($spec) => filled($product->model_number) && strcasecmp(trim($spec->value()), trim($product->model_number)) === 0))
        @if ($specs->isNotEmpty())
            <section class="mt-16">
                <h2 class="text-xl font-semibold text-slate-900">{{ __('store.specifications') }}</h2>
                <dl class="mt-4 grid gap-x-10 border-t border-slate-200 text-sm md:grid-cols-2">
                    @foreach ($specs as $spec)
                        <div class="grid grid-cols-[minmax(0,2fr)_minmax(0,3fr)] gap-4 border-b border-slate-200 py-3">
                            {{-- Imported spec labels are English only; lang/*.json translates the known ones and passes others through. --}}
                            <dt class="text-slate-500">{{ __($spec->spec_key) }}</dt>
                            <dd class="font-medium break-words text-slate-900">{{ $spec->value() }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endif

        <!-- Related -->
        @if ($related->isNotEmpty())
            <section class="mt-16">
                <h2 class="text-xl font-semibold text-slate-900">{{ __('store.related_products') }}</h2>
                <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($related as $relatedProduct)
                        <x-store.product-card :product="$relatedProduct" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    <x-store.company-support />
</x-store.layout>
