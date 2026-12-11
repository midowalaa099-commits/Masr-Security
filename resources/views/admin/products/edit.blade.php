<x-admin.layout title="{{ __('admin.products') }}">

    @php
        $statuses = \App\Enums\ProductStatus::cases();
        $types = \App\Enums\ProductType::cases();
        $existingSpecs = $product->specs
            ->map(fn ($s) => ['id' => $s->id, 'key' => $s->spec_key, 'value_en' => $s->spec_value_en, 'value_ar' => $s->spec_value_ar])
            ->values();
    @endphp

    <div class="mx-auto w-full max-w-7xl">
        <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
            <div>
                <a href="{{ route('admin.products.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-brand-700">
                    <svg class="h-4 w-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>
                    {{ __('admin.products') }}
                </a>
                <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('admin.edit') }} · {{ $product->name_en }}</h1>
            </div>
            <span class="inline-flex items-center gap-2 rounded-full border border-brand-100 bg-brand-50 px-3 py-1.5 text-xs font-bold text-brand-800">
                <span class="h-2 w-2 rounded-full bg-brand-600"></span>
                {{ __('admin.products') }}
            </span>
        </div>

        <form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data"
            class="space-y-7">
            @csrf
            @method('PUT')

        <div class="ui-panel space-y-6 rounded-3xl p-5 sm:p-8">
            <div class="flex items-center gap-3 border-b border-slate-100 pb-5">
                <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-brand-50 text-brand-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" /><path stroke-linecap="round" stroke-linejoin="round" d="M18 14v4.75A2.25 2.25 0 0115.75 21h-10.5A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" /></svg>
                </span>
                <div>
                    <h2 class="text-base font-bold text-slate-900">{{ __('admin.product_info') }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{{ __('admin.edit') }} · {{ __('admin.products') }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <x-input-label for="name_en" :value="__('admin.name_en')" />
                    <x-text-input id="name_en" name="name_en" class="mt-1 block w-full" :value="old('name_en', $product->name_en)" required />
                    <x-input-error :messages="$errors->get('name_en')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="name_ar" :value="__('admin.name_ar')" />
                    <x-text-input id="name_ar" name="name_ar" class="mt-1 block w-full" :value="old('name_ar', $product->name_ar)" required />
                    <x-input-error :messages="$errors->get('name_ar')" class="mt-2" />
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div>
                    <x-input-label for="sku" :value="__('admin.sku')" />
                    <x-text-input id="sku" name="sku" class="mt-1 block w-full" :value="old('sku', $product->sku)" dir="ltr" required />
                    <x-input-error :messages="$errors->get('sku')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="slug" :value="__('admin.slug')" />
                    <x-text-input id="slug" name="slug" class="mt-1 block w-full" :value="old('slug', $product->slug)" dir="ltr" />
                    <x-input-error :messages="$errors->get('slug')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="category_id" :value="__('admin.categories')" />
                    <select id="category_id" name="category_id" class="mt-1 block w-full rounded-lg border-slate-300 focus:border-brand-500 focus:ring-brand-500">
                        <option value="">— {{ __('admin.none') }} —</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('category_id', $product->category_id) === (string) $category->id)>{{ $category->name_en }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="model_number" :value="__('admin.model_number')" />
                    <x-text-input id="model_number" name="model_number" class="mt-1.5 block w-full" :value="old('model_number', $product->model_number)" />
                    <x-input-error :messages="$errors->get('model_number')" class="mt-2" />
                </div>
            </div>

            <x-admin.product-brand-selector :brands="$brands" :value="$product->brand" />

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <x-input-label for="description_en" :value="__('admin.description_en')" />
                    <textarea id="description_en" name="description_en" rows="4"
                        class="mt-1 block w-full rounded-lg border-slate-300 focus:border-brand-500 focus:ring-brand-500">{{ old('description_en', $product->description_en) }}</textarea>
                    <x-input-error :messages="$errors->get('description_en')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="description_ar" :value="__('admin.description_ar')" />
                    <textarea id="description_ar" name="description_ar" rows="4"
                        class="mt-1 block w-full rounded-lg border-slate-300 focus:border-brand-500 focus:ring-brand-500">{{ old('description_ar', $product->description_ar) }}</textarea>
                    <x-input-error :messages="$errors->get('description_ar')" class="mt-2" />
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="ui-panel space-y-6 rounded-3xl p-5 sm:p-7">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-400">{{ __('admin.pricing') }}</h2>

                <div>
                    <x-input-label for="price" :value="__('admin.price')" />
                    <x-text-input id="price" type="number" step="0.01" min="0.01" name="price" class="mt-1 block w-full" :value="old('price', $product->price)" required />
                    <p class="mt-1 text-xs text-slate-500">{{ __('admin.price_includes_shipping') }}</p>
                    <p class="mt-1 text-sm text-slate-500">{{ __('admin.quote_price_help') }}</p>
                    <x-input-error :messages="$errors->get('price')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="sale_price" :value="__('admin.sale_price')" />
                    <x-text-input id="sale_price" type="number" step="0.01" min="0" name="sale_price" class="mt-1 block w-full" :value="old('sale_price', $product->sale_price)" />
                    <x-input-error :messages="$errors->get('sale_price')" class="mt-2" />
                </div>

                <h2 class="pt-2 text-sm font-bold uppercase tracking-wider text-slate-400">{{ __('admin.inventory') }}</h2>

                <div>
                    <x-input-label for="stock_quantity" :value="__('admin.stock')" />
                    <x-text-input id="stock_quantity" type="number" name="stock_quantity" class="mt-1 block w-full" :value="old('stock_quantity', $product->stock_quantity)" placeholder="{{ __('admin.none') }}" />
                    <p class="mt-1 text-xs text-slate-500">{{ __('admin.optional_internal_stock') }}</p>
                    <x-input-error :messages="$errors->get('stock_quantity')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="low_stock_threshold" :value="__('admin.low_stock_threshold')" />
                    <x-text-input id="low_stock_threshold" type="number" min="0" name="low_stock_threshold" class="mt-1 block w-full" :value="old('low_stock_threshold', $product->low_stock_threshold)" required />
                    <x-input-error :messages="$errors->get('low_stock_threshold')" class="mt-2" />
                </div>

                <h2 class="pt-2 text-sm font-bold uppercase tracking-wider text-slate-400">{{ __('admin.status') }}</h2>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="status" :value="__('admin.status')" />
                        <select id="status" name="status" class="mt-1 block w-full rounded-lg border-slate-300 focus:border-brand-500 focus:ring-brand-500">
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" @selected(old('status', $product->status->value) === $status->value)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('status')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="type" :value="__('admin.type')" />
                        <select id="type" name="type" class="mt-1 block w-full rounded-lg border-slate-300 focus:border-brand-500 focus:ring-brand-500">
                            @foreach ($types as $type)
                                <option value="{{ $type->value }}" @selected(old('type', $product->type->value) === $type->value)>{{ $type->label() }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('type')" class="mt-2" />
                    </div>
                </div>

                <label class="flex cursor-pointer items-center gap-2 text-sm font-semibold text-slate-700">
                    <input type="checkbox" name="featured" value="1" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" @checked(old('featured', $product->featured))>
                    {{ __('store.featured_products') }}
                </label>
            </div>

            <div class="ui-panel space-y-6 rounded-3xl p-5 sm:p-7 lg:col-span-2">
                    <h2 class="pt-2 text-sm font-bold uppercase tracking-wider text-slate-400">{{ __('admin.specs') }}</h2>

                    <div x-data="{
                        specs: {{ Illuminate\Support\Js::from($existingSpecs) }},
                        add() { this.specs.push({ id: null, key: '', value_en: '', value_ar: '' }); },
                        remove(index) { this.specs.splice(index, 1); },
                    }">
                        <template x-for="(spec, index) in specs" :key="index">
                            <div class="mb-3 grid grid-cols-1 gap-3 sm:grid-cols-[1fr_1fr_1fr_auto]">
                                <template x-if="spec.id"><input type="hidden" :name="`specs[${index}][id]`" :value="spec.id" /></template>
                                <input type="text" x-model="spec.key" :name="`specs[${index}][key]`" placeholder="{{ __('admin.spec_key') }}"
                                    class="rounded-lg border-slate-300 px-3 py-2 text-sm" />
                                <input type="text" x-model="spec.value_en" :name="`specs[${index}][value_en]`" placeholder="{{ __('admin.spec_value_en') }}"
                                    class="rounded-lg border-slate-300 px-3 py-2 text-sm" />
                                <input type="text" x-model="spec.value_ar" :name="`specs[${index}][value_ar]`" placeholder="{{ __('admin.spec_value_ar') }}"
                                    class="rounded-lg border-slate-300 px-3 py-2 text-sm" />
                                <button type="button" x-on:click="remove(index)" class="rounded-lg border border-slate-200 px-3 py-2 text-rose-500 hover:bg-rose-50">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                                </button>
                            </div>
                        </template>
                        <button type="button" x-on:click="add()"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-brand-200 bg-brand-50 px-4 py-2 text-sm font-bold text-brand-700 hover:bg-brand-100">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                            {{ __('admin.add_spec') }}
                        </button>
                    </div>
            </div>
        </div>

        <div class="sticky bottom-3 z-10 -mx-2 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200/80 bg-white/95 p-3 shadow-xl shadow-slate-900/10 backdrop-blur-xl sm:mx-0 sm:px-5">
            <p class="hidden text-xs font-medium text-slate-500 sm:block">{{ __('admin.product_info') }}</p>
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.products.index') }}" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-500 transition hover:bg-slate-100 hover:text-slate-800">{{ __('admin.cancel') }}</a>
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-brand-700 px-5 py-2.5 text-sm font-bold text-white shadow-lg shadow-brand-900/15 transition hover:-translate-y-0.5 hover:bg-brand-800">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6" /></svg>
                    {{ __('admin.save') }}
                </button>
            </div>
        </div>
        </form>
        <section class="ui-panel mt-6 rounded-3xl p-5 sm:p-7">
            <h2 class="ui-eyebrow text-slate-500">{{ __('admin.images') }}</h2>
            @php($galleryImages = $product->images->map(fn ($image) => ['id' => $image->id, 'url' => $image->url, 'illustrative' => $image->isIllustrative()])->values())
            @php($galleryOptions = ['productId' => $product->id, 'reorderUrl' => route('admin.products.images.reorder'), 'csrf' => csrf_token(), 'errorMessage' => __('admin.image_save_failed')])
            <div x-data="productGallery({{ Illuminate\Support\Js::from($galleryImages) }}, {{ Illuminate\Support\Js::from($galleryOptions) }})">
                <p x-cloak x-show="error" x-text="error" role="alert" class="my-3 rounded-lg bg-rose-50 p-3 text-sm text-rose-700"></p>
                <div class="my-4 flex flex-wrap items-start gap-3">
                    @foreach ($product->images as $index => $image)
                        <div x-bind:style="'order:' + images.findIndex(image => image.id === {{ $image->id }})">
                            <x-store.image :src="$image->url" alt="{{ $product->trans('name') }}" class="h-24 w-24 rounded-xl border border-slate-200 object-contain" width="160" height="160" sizes="96px" />
                            @if ($image->isIllustrative())<p class="max-w-24 text-xs text-slate-500">{{ __('admin.illustrative_photo') }}</p>@endif
                            <div class="mt-1 flex items-center justify-center gap-1">
                                <button type="button" x-on:click="move({{ $image->id }}, -1)" :disabled="saving || images[0].id === {{ $image->id }}" class="rounded border px-2 py-1 disabled:opacity-30" aria-label="{{ __('admin.catalog_previous') }}">←</button>
                                <button type="button" x-on:click="move({{ $image->id }}, 1)" :disabled="saving || images[images.length - 1].id === {{ $image->id }}" class="rounded border px-2 py-1 disabled:opacity-30" aria-label="{{ __('admin.catalog_next') }}">→</button>
                                <form action="{{ route('admin.products.images.destroy', $image) }}" method="POST">
                                    @csrf @method('DELETE')
                                    <button type="submit" :disabled="saving" class="rounded border border-rose-200 px-2 py-1 text-rose-500" aria-label="{{ __('admin.delete') }}">×</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                    @if ($product->images->isEmpty())<p class="text-sm text-slate-400">{{ __('admin.no_images') }}</p>@endif
                </div>
                <form method="POST" action="{{ route('admin.products.images.store', $product) }}" enctype="multipart/form-data" class="flex flex-wrap gap-2">
                    @csrf
                    <input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp" required class="block w-full rounded-lg border border-slate-300 text-sm sm:w-auto" />
                    <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 font-bold text-white">{{ __('admin.upload') }}</button>
                </form>
                <p class="mt-2 text-sm text-slate-500">{{ __('admin.max_images') }}</p>
                <x-input-error :messages="$errors->get('images')" class="mt-2" />
                @foreach ($errors->get('images.*') as $messages)<x-input-error :messages="$messages" class="mt-2" />@endforeach
            </div>
        </section>
    </div>

</x-admin.layout>
