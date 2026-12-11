@php($preserved = request()->only(['q', 'min_price', 'max_price', 'sort', 'section']))
<div class="grid min-w-0 grid-cols-1 gap-3">
    <x-store.chip-row name="brands" :label="__('admin.brands')">
        @foreach ($sections as $key => $label)
            <a data-shop-link href="{{ route('shop', array_merge(request()->only(['q', 'min_price', 'max_price', 'sort']), ['section' => $key])) }}" @if($section === $key) aria-current="page" @endif class="inline-flex min-h-11 shrink-0 items-center whitespace-nowrap rounded-xl border px-4 text-sm font-bold {{ $section === $key ? 'border-brand-700 bg-brand-700 text-white' : 'border-slate-200 bg-white text-slate-600' }}">{{ $label }}</a>
        @endforeach
    </x-store.chip-row>
    <p class="ui-eyebrow text-slate-500">{{ __('store.categories') }}</p>
    <x-store.chip-row name="categories" :label="__('store.categories')">
        <a data-shop-link href="{{ route('shop', $preserved) }}" @if(!$selectedCategory) aria-current="page" @endif class="inline-flex min-h-11 shrink-0 items-center whitespace-nowrap rounded-xl border px-4 text-sm font-bold {{ !$selectedCategory ? 'border-brand-700 bg-brand-700 text-white' : 'border-slate-200 bg-white text-slate-600' }}">{{ __('catalog.all_categories') }}</a>
        @foreach ($categories as $category)
            <a data-shop-link href="{{ route('shop', $preserved + ['category' => $category->id]) }}" @if($rootCategory?->id === $category->id) aria-current="page" @endif class="inline-flex min-h-11 shrink-0 items-center whitespace-nowrap rounded-xl border px-4 text-sm font-bold {{ $rootCategory?->id === $category->id ? 'border-brand-700 bg-brand-700 text-white' : 'border-slate-200 bg-white text-slate-600' }}">{{ $category->trans('name') }}</a>
        @endforeach
    </x-store.chip-row>
    @if ($rootCategory && $categoryGroups->get($rootCategory->id, collect())->isNotEmpty())
        <x-store.chip-row name="children" :label="$rootCategory->trans('name')">
            @foreach (collect([$rootCategory])->merge($categoryGroups->get($rootCategory->id, collect())) as $category)
                <a data-shop-link href="{{ route('shop', $preserved + ['category' => $category->id]) }}" @if($selectedCategory?->id === $category->id) aria-current="page" @endif class="inline-flex min-h-11 shrink-0 items-center whitespace-nowrap rounded-xl border px-4 text-sm font-bold {{ $selectedCategory?->id === $category->id ? 'border-brand-700 bg-brand-700 text-white' : 'border-slate-200 bg-white text-slate-600' }}">{{ $category->id === $rootCategory->id ? __('store.all') : $category->trans('name') }}</a>
            @endforeach
        </x-store.chip-row>
    @endif
    <details class="rounded-2xl border border-slate-200 bg-white p-4" :open="filterOpen">
        <summary @click.prevent="filterOpen = !filterOpen" class="flex min-h-11 cursor-pointer items-center justify-between font-bold text-brand-800">{{ __('store.refine_by') }} <span aria-hidden="true">⌄</span></summary>
        <form data-shop-form action="{{ route('shop') }}" method="GET" class="mt-3 grid gap-3 sm:grid-cols-4">
            <input type="hidden" name="section" value="{{ $section }}">
            @if(request('category'))<input type="hidden" name="category" value="{{ request('category') }}">@endif
            <label class="grid gap-1 text-sm">{{ __('store.search') }}<input type="search" name="q" value="{{ request('q') }}" class="min-h-11 w-full rounded-xl border-slate-200"></label>
            <label class="grid gap-1 text-sm">{{ __('store.min_price') }}<input type="number" name="min_price" min="0" step="0.01" value="{{ request('min_price') }}" class="min-h-11 w-full rounded-xl border-slate-200" dir="ltr"></label>
            <label class="grid gap-1 text-sm">{{ __('store.max_price') }}<input type="number" name="max_price" min="0" step="0.01" value="{{ request('max_price') }}" class="min-h-11 w-full rounded-xl border-slate-200" dir="ltr"></label>
            <label class="grid gap-1 text-sm">{{ __('store.sort') }}<select name="sort" class="min-h-11 rounded-xl border-slate-200">
                @foreach (['newest' => 'sort_newest', 'price_asc' => 'sort_price_low', 'price_desc' => 'sort_price_high', 'name' => 'sort_name'] as $key => $label)<option value="{{ $key }}" @selected(request('sort','newest') === $key)>{{ __('store.'.$label) }}</option>@endforeach
            </select></label>
            <button type="submit" class="ui-button-primary">{{ __('store.filter') }}</button>
            <a data-shop-link href="{{ route('shop', ['section' => $section]) }}" class="inline-flex min-h-11 items-center font-bold text-brand-700">{{ __('store.clear_filters') }}</a>
        </form>
    </details>
</div>
