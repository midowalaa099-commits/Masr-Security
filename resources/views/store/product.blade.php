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
            @php
                $variants = app(\App\Services\MediaVariants::class);
                $galleryImages = $product->images->map(fn ($image) => $variants->attributes($image->url, 960) + ['full' => $image->url, 'illustrative' => $image->isIllustrative()])->values();
                // Products without uploaded photos can still have a fallback image; it gets the same viewer.
                if ($galleryImages->isEmpty() && $product->firstImageUrl()) {
                    $galleryImages = collect([$variants->attributes($product->firstImageUrl(), 960) + ['full' => $product->firstImageUrl(), 'illustrative' => $product->firstImageIsIllustrative()]]);
                }
                $firstSource = $product->images->first()?->url ?? $product->firstImageUrl();
            @endphp
            @php($isRtl = app()->getLocale() === 'ar')
            <div x-data="productPhotoViewer({{ Illuminate\Support\Js::from($galleryImages) }}, {{ Illuminate\Support\Js::from(__('store.photo_counter')) }})">
                <div class="overflow-hidden rounded-md border border-slate-200 bg-white">
                    @if ($galleryImages->isNotEmpty())
                        <button type="button" @click="open($el)" class="group relative block w-full cursor-zoom-in" aria-label="{{ __('store.open_photo') }}">
                            <x-store.image :src="$firstSource" x-bind:src="image.src" x-bind:srcset="image.srcset" x-bind:width="image.width" x-bind:height="image.height" sizes="(min-width: 1024px) 50vw, 100vw" :alt="$product->trans('name')"
                                :priority="true" class="aspect-[4/3] w-full object-contain" />
                            <span class="pointer-events-none absolute bottom-3 end-3 inline-flex h-10 w-10 items-center justify-center rounded-md border border-slate-200 bg-white/90 text-slate-700 group-hover:text-brand-700" aria-hidden="true">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607ZM10.5 7.5v6m3-3h-6" /></svg>
                            </span>
                        </button>
                        <p x-cloak x-show="image.illustrative" class="px-4 py-2 text-sm text-slate-600">{{ __('store.illustrative_photo') }}</p>
                    @else
                        <div class="flex aspect-[4/3] w-full items-center justify-center bg-slate-100 text-slate-300">
                            <svg class="h-20 w-20" fill="none" stroke="currentColor" stroke-width="1.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" /></svg>
                        </div>
                    @endif
                </div>

                @if ($product->images->count() > 1)
                    <div class="mt-4 grid grid-cols-5 gap-3">
                        @foreach ($product->images as $index => $image)
                            <button type="button" @click="active = {{ $index }}" :aria-current="active === {{ $index }}"
                                aria-label="{{ __('store.show_photo', ['number' => $index + 1]) }}"
                                :class="active === {{ $index }} ? 'border-brand-600' : 'border-slate-200 hover:border-slate-400'"
                                class="overflow-hidden rounded-md border-2 bg-white p-1 transition-colors">
                                <x-store.image :src="$image->url" width="160" height="120" sizes="20vw" alt="" class="aspect-[4/3] w-full object-contain" />
                            </button>
                        @endforeach
                    </div>
                @endif

                @if ($galleryImages->isNotEmpty())
                    {{-- Full-screen viewer. Clicking the photo zooms to 2x around that point; scrolling pans. --}}
                    <dialog x-ref="viewer" @close="onClose()" @click="if ($event.target === $el) close()"
                        @if ($product->images->count() > 1)
                            @keydown.right.prevent="move({{ $isRtl ? '-1' : '1' }})" @keydown.left.prevent="move({{ $isRtl ? '1' : '-1' }})"
                        @endif
                        aria-label="{{ $product->trans('name') }}"
                        class="fixed inset-0 m-auto h-[92dvh] max-h-[92dvh] w-[96vw] max-w-6xl rounded-lg bg-white p-0 text-slate-900 backdrop:bg-navy-950/85">
                        <div class="flex h-full flex-col">
                            <div class="flex shrink-0 items-center justify-between gap-3 border-b border-slate-200 px-4 py-3">
                                <p class="min-w-0 truncate text-sm font-semibold">{{ $product->trans('name') }}</p>
                                <div class="flex shrink-0 items-center gap-2">
                                    <button type="button" @click="toggleZoom()" class="rounded-md border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50"
                                        x-text="zoomed ? {{ Illuminate\Support\Js::from(__('store.zoom_out')) }} : {{ Illuminate\Support\Js::from(__('store.zoom_in')) }}">{{ __('store.zoom_in') }}</button>
                                    <button type="button" @click="close()" autofocus class="rounded-md border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50">{{ __('store.close') }}</button>
                                </div>
                            </div>
                            {{-- dir="ltr" keeps scrollLeft maths the same in Arabic. --}}
                            <div x-ref="stage" dir="ltr" class="min-h-0 flex-1 overflow-auto" :class="zoomed ? 'cursor-zoom-out' : 'cursor-zoom-in flex items-center justify-center'">
                                <img x-ref="photo" :src="image.full" :alt="{{ Illuminate\Support\Js::from($product->trans('name')) }}" @click="toggleZoom($event)" draggable="false"
                                    :class="zoomed ? 'w-[200%] max-w-none' : 'max-h-full max-w-full object-contain'" class="block select-none">
                            </div>
                            @if ($product->images->count() > 1)
                                <div class="grid shrink-0 grid-cols-[auto_1fr_auto] items-center gap-2 border-t border-slate-200 px-4 py-3">
                                    <button type="button" @click="move(-1)" class="rounded-md border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50">{{ __('store.previous_photo') }}</button>
                                    <p class="text-center text-sm text-slate-500 tabular-nums" x-text="counter" aria-live="polite"></p>
                                    <button type="button" @click="move(1)" class="rounded-md border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50">{{ __('store.next_photo') }}</button>
                                </div>
                            @endif
                        </div>
                    </dialog>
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

                @if (setting('whatsapp'))
                    {{-- Installers often settle compatibility questions over WhatsApp, so the chat opens already naming this product. --}}
                    <a href="https://wa.me/{{ preg_replace('/\D/', '', (string) setting('whatsapp')) }}?text={{ rawurlencode(__('store.whatsapp_help_message', ['product' => $product->trans('name'), 'model' => $product->model_number ?: $product->sku, 'url' => route('products.show', $product)])) }}"
                        target="_blank" rel="noopener" class="mt-3 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-lg border border-green-600 px-6 text-sm font-semibold text-green-700 transition-colors hover:bg-green-50 sm:w-auto">
                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.25-.46-2.39-1.47-.88-.79-1.48-1.76-1.65-2.06-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.88 1.22 3.08.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.08 1.76-.72 2.01-1.42.25-.7.25-1.29.17-1.42-.07-.12-.27-.2-.57-.35zM12.04 21.5h-.01a9.45 9.45 0 01-4.82-1.32l-.35-.21-3.58.94.96-3.49-.23-.36a9.43 9.43 0 01-1.45-5.03c0-5.22 4.25-9.47 9.48-9.47 2.53 0 4.91.99 6.7 2.78a9.4 9.4 0 012.77 6.7c0 5.22-4.25 9.46-9.47 9.46zm8.06-17.53A11.33 11.33 0 0012.04.63C5.76.63.65 5.74.65 12.02c0 2.01.52 3.97 1.52 5.7L.55 23.62l6.04-1.58a11.37 11.37 0 005.44 1.39h.01c6.28 0 11.39-5.11 11.39-11.39 0-3.04-1.18-5.9-3.33-8.05z"/></svg>
                        {{ __('store.whatsapp_help') }}
                    </a>
                @endif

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
