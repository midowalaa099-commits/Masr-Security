<x-admin.layout title="{{ __('admin.products') }}">

    @php
        $statuses = \App\Enums\ProductStatus::cases();
        $types = \App\Enums\ProductType::cases();
    @endphp

    <div class="mx-auto w-full max-w-7xl">
        <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
            <div>
                <a href="{{ route('admin.products.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-brand-700">
                    <svg class="h-4 w-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>
                    {{ __('admin.products') }}
                </a>
                <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('admin.product_info') }}</h1>
            </div>
            <span class="inline-flex items-center gap-2 rounded-full border border-brand-100 bg-brand-50 px-3 py-1.5 text-xs font-bold text-brand-800">
                <span class="h-2 w-2 rounded-full bg-brand-600"></span>
                {{ __('admin.add_new') }}
            </span>
        </div>

        <form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data"
            class="space-y-7">
            @csrf

        <div class="ui-panel space-y-6 rounded-3xl p-5 sm:p-8">
            <div class="flex items-center gap-3 border-b border-slate-100 pb-5">
                <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-brand-50 text-brand-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                </span>
                <div>
                    <h2 class="text-base font-bold text-slate-900">{{ __('admin.product_info') }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{{ __('admin.add_new') }} · {{ __('admin.products') }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <x-input-label for="name_en" :value="__('admin.name_en')" />
                    <x-text-input id="name_en" name="name_en" class="mt-1 block w-full" :value="old('name_en')" required />
                    <x-input-error :messages="$errors->get('name_en')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="name_ar" :value="__('admin.name_ar')" />
                    <x-text-input id="name_ar" name="name_ar" class="mt-1 block w-full" :value="old('name_ar')" required />
                    <x-input-error :messages="$errors->get('name_ar')" class="mt-2" />
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div>
                    <x-input-label for="sku" :value="__('admin.sku')" />
                    <x-text-input id="sku" name="sku" class="mt-1 block w-full" :value="old('sku')" dir="ltr" placeholder="HIK-DS-2CD" required />
                    <x-input-error :messages="$errors->get('sku')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="slug" :value="__('admin.slug')" />
                    <x-text-input id="slug" name="slug" class="mt-1 block w-full" :value="old('slug')" dir="ltr" />
                    <x-input-error :messages="$errors->get('slug')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="category_id" :value="__('admin.categories')" />
                    <select id="category_id" name="category_id" class="mt-1 block w-full rounded-lg border-slate-300 focus:border-brand-500 focus:ring-brand-500">
                        <option value="">— {{ __('admin.none') }} —</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>{{ $category->name_en }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="model_number" :value="__('admin.model_number')" />
                    <x-text-input id="model_number" name="model_number" class="mt-1.5 block w-full" :value="old('model_number')" />
                    <x-input-error :messages="$errors->get('model_number')" class="mt-2" />
                </div>
            </div>

            <x-admin.product-brand-selector :brands="$brands" />

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <x-input-label for="description_en" :value="__('admin.description_en')" />
                    <textarea id="description_en" name="description_en" rows="4"
                        class="mt-1 block w-full rounded-lg border-slate-300 focus:border-brand-500 focus:ring-brand-500">{{ old('description_en') }}</textarea>
                    <x-input-error :messages="$errors->get('description_en')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="description_ar" :value="__('admin.description_ar')" />
                    <textarea id="description_ar" name="description_ar" rows="4"
                        class="mt-1 block w-full rounded-lg border-slate-300 focus:border-brand-500 focus:ring-brand-500">{{ old('description_ar') }}</textarea>
                    <x-input-error :messages="$errors->get('description_ar')" class="mt-2" />
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="ui-panel space-y-6 rounded-3xl p-5 sm:p-7">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-400">{{ __('admin.pricing') }}</h2>

                <div>
                    <x-input-label for="price" :value="__('admin.price')" />
                    <x-text-input id="price" type="number" step="0.01" min="0.01" name="price" class="mt-1 block w-full" :value="old('price')" required />
                    <p class="mt-1 text-xs text-slate-500">{{ __('admin.price_includes_shipping') }}</p>
                    <p class="mt-1 text-sm text-slate-500">{{ __('admin.quote_price_help') }}</p>
                    <x-input-error :messages="$errors->get('price')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="sale_price" :value="__('admin.sale_price')" />
                    <x-text-input id="sale_price" type="number" step="0.01" min="0" name="sale_price" class="mt-1 block w-full" :value="old('sale_price')" />
                    <x-input-error :messages="$errors->get('sale_price')" class="mt-2" />
                </div>

                <h2 class="pt-2 text-sm font-bold uppercase tracking-wider text-slate-400">{{ __('admin.inventory') }}</h2>

                <div>
                    <x-input-label for="stock_quantity" :value="__('admin.stock')" />
                    <x-text-input id="stock_quantity" type="number" min="0" name="stock_quantity" class="mt-1 block w-full" :value="old('stock_quantity')" placeholder="{{ __('admin.none') }}" />
                    <p class="mt-1 text-xs text-slate-500">{{ __('admin.optional_internal_stock') }}</p>
                    <x-input-error :messages="$errors->get('stock_quantity')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="low_stock_threshold" :value="__('admin.low_stock_threshold')" />
                    <x-text-input id="low_stock_threshold" type="number" min="0" name="low_stock_threshold" class="mt-1 block w-full" :value="old('low_stock_threshold', 5)" required />
                    <x-input-error :messages="$errors->get('low_stock_threshold')" class="mt-2" />
                </div>

                <h2 class="pt-2 text-sm font-bold uppercase tracking-wider text-slate-400">{{ __('admin.status') }}</h2>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="status" :value="__('admin.status')" />
                        <select id="status" name="status" class="mt-1 block w-full rounded-lg border-slate-300 focus:border-brand-500 focus:ring-brand-500">
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" @selected(old('status', \App\Enums\ProductStatus::Draft->value) === $status->value)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('status')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="type" :value="__('admin.type')" />
                        <select id="type" name="type" class="mt-1 block w-full rounded-lg border-slate-300 focus:border-brand-500 focus:ring-brand-500">
                            @foreach ($types as $type)
                                <option value="{{ $type->value }}" @selected(old('type', \App\Enums\ProductType::Simple->value) === $type->value)>{{ $type->label() }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('type')" class="mt-2" />
                    </div>
                </div>

                <label class="flex cursor-pointer items-center gap-2 text-sm font-semibold text-slate-700">
                    <input type="checkbox" name="featured" value="1" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" @checked(old('featured'))>
                    {{ __('store.featured_products') }}
                </label>
            </div>

            <div class="ui-panel space-y-6 rounded-3xl p-5 sm:p-7 lg:col-span-2">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-400">{{ __('admin.images') }}</h2>

                <input type="file" name="images[]" multiple accept="image/*"
                    class="block w-full rounded-lg border border-slate-300 text-sm text-slate-500 file:mr-3 file:rounded-l-lg file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-slate-700" />
                <p class="text-xs text-slate-400">{{ __('admin.max_images') }}</p>
                <x-input-error :messages="$errors->get('images')" class="mt-2" />

                <h2 class="pt-2 text-sm font-bold uppercase tracking-wider text-slate-400">{{ __('admin.specs') }}</h2>

                <div x-data="{ specs: [] }">
                    <template x-for="(spec, index) in specs" :key="index">
                        <div class="mb-3 grid grid-cols-1 gap-3 sm:grid-cols-[1fr_1fr_1fr_auto]">
                            <input type="text" x-model="spec.key" :name="`specs[${index}][key]`" placeholder="{{ __('admin.spec_key') }}"
                                class="rounded-lg border-slate-300 px-3 py-2 text-sm" />
                            <input type="text" x-model="spec.value_en" :name="`specs[${index}][value_en]`" placeholder="{{ __('admin.spec_value_en') }}"
                                class="rounded-lg border-slate-300 px-3 py-2 text-sm" />
                            <input type="text" x-model="spec.value_ar" :name="`specs[${index}][value_ar]`" placeholder="{{ __('admin.spec_value_ar') }}"
                                class="rounded-lg border-slate-300 px-3 py-2 text-sm" />
                            <button type="button" x-on:click="specs.splice(index, 1)" class="rounded-lg border border-slate-200 px-3 py-2 text-rose-500 hover:bg-rose-50">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                            </button>
                        </div>
                    </template>
                    <button type="button" x-on:click="specs.push({ key: '', value_en: '', value_ar: '' })"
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
                    {{ __('admin.create') }}
                </button>
            </div>
        </div>
        </form>
    </div>

</x-admin.layout>
