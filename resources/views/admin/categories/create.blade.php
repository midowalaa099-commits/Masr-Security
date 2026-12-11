<x-admin.layout title="{{ __('admin.categories') }}">
    <x-admin.page-heading :title="__('admin.add_new').' · '.__('admin.categories')" :description="__('admin.category_create_intro')" />

    <form method="POST" action="{{ route('admin.categories.store') }}" enctype="multipart/form-data"
        class="ui-panel max-w-4xl space-y-6 rounded-3xl p-5 sm:p-8">
        @csrf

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

        <div>
            <x-input-label for="slug" :value="__('admin.slug')" />
            <x-text-input id="slug" name="slug" class="mt-1 block w-full" :value="old('slug')" placeholder="cctv-cameras" dir="ltr" />
            <x-input-error :messages="$errors->get('slug')" class="mt-2" />
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <x-input-label for="parent_id" :value="__('admin.parent_category')" />
                <select id="parent_id" name="parent_id" class="mt-1 block w-full rounded-lg border-slate-300 focus:border-brand-500 focus:ring-brand-500">
                    <option value="">— {{ __('admin.none') }} —</option>
                    @foreach ($parents as $parent)
                        <option value="{{ $parent->id }}" @selected((string) old('parent_id') === (string) $parent->id)>{{ $parent->name_en }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('parent_id')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="sort_order" :value="__('admin.sort_order')" />
                <x-text-input id="sort_order" type="number" name="sort_order" class="mt-1 block w-full" :value="old('sort_order', 1)" min="0" />
                <x-input-error :messages="$errors->get('sort_order')" class="mt-2" />
            </div>
        </div>

        @php
            $selectedBrandIds = old('brand_ids', []);
            $selectedBrandIds = is_array($selectedBrandIds) ? $selectedBrandIds : [];
        @endphp
        <fieldset class="rounded-2xl border border-slate-200 p-4">
            <legend class="px-2 text-sm font-semibold text-slate-700">{{ __('admin.brands') }}</legend>
            <p id="category-brands-hint" class="mb-4 text-sm text-slate-500">{{ __('admin.category_brands_hint') }}</p>
            <input type="hidden" name="brand_ids" value="">
            <div class="flex flex-wrap gap-3" aria-describedby="category-brands-hint">
                @foreach ($brands as $brand)
                    <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700">
                        <input type="checkbox" name="brand_ids[]" value="{{ $brand->id }}"
                            @checked(in_array($brand->id, $selectedBrandIds))
                            class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                        {{ $brand->name }}
                    </label>
                @endforeach
            </div>
            <x-input-error :messages="$errors->get('brand_ids')" class="mt-2" />
            <x-input-error :messages="collect($errors->get('brand_ids.*'))->flatten()->all()" class="mt-2" />
        </fieldset>

        <div>
            <x-input-label for="image" :value="__('admin.image')" />
            <input id="image" type="file" name="image" accept="image/*"
                class="mt-1 block w-full rounded-lg border border-slate-300 text-sm text-slate-500 file:mr-3 file:rounded-l-lg file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-slate-700" />
            <x-input-error :messages="$errors->get('image')" class="mt-2" />
        </div>

        <label class="flex cursor-pointer items-center gap-2 text-sm font-semibold text-slate-700">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" @checked(old('is_active', true))>
            {{ __('admin.status_active') }}
        </label>

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('admin.categories.index') }}" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-500 transition hover:bg-slate-100 hover:text-slate-800">{{ __('admin.cancel') }}</a>
            <button type="submit" class="ui-button-primary">{{ __('admin.create') }}</button>
        </div>
    </form>
</x-admin.layout>