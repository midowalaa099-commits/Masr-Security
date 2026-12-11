@php($preserved = request()->only(['q', 'min_price', 'max_price', 'sort', 'section']))
<div class="grid min-w-0 grid-cols-1 gap-3">
    <x-store.chip-row name="brands" :label="__('admin.brands')">
        @foreach ($sections as $key => $label)
            <a data-shop-link href="{{ route('shop', array_merge(request()->only(['q', 'min_price', 'max_price', 'sort']), ['section' => $key])) }}" @if($section === $key) aria-current="page" @endif class="inline-flex min-h-11 shrink-0 items-center whitespace-nowrap rounded-lg border px-4 text-sm font-medium {{ $section === $key ? 'border-brand-700 bg-brand-700 text-white' : 'border-slate-300 bg-white text-slate-700 hover:border-slate-400' }}">{{ $label }}</a>
        @endforeach
    </x-store.chip-row>
    <p class="text-sm font-medium text-slate-600">{{ __('store.categories') }}</p>
    <x-store.chip-row name="categories" :label="__('store.categories')">
        <a data-shop-link href="{{ route('shop', $preserved) }}" @if(!$selectedCategory) aria-current="page" @endif class="inline-flex min-h-11 shrink-0 items-center whitespace-nowrap rounded-lg border px-4 text-sm font-medium {{ !$selectedCategory ? 'border-brand-700 bg-brand-700 text-white' : 'border-slate-300 bg-white text-slate-700 hover:border-slate-400' }}">{{ __('catalog.all_categories') }}</a>
        @foreach ($categories as $category)
            <a data-shop-link href="{{ route('shop', $preserved + ['category' => $category->id]) }}" @if($rootCategory?->id === $category->id) aria-current="page" @endif class="inline-flex min-h-11 shrink-0 items-center whitespace-nowrap rounded-lg border px-4 text-sm font-medium {{ $rootCategory?->id === $category->id ? 'border-brand-700 bg-brand-700 text-white' : 'border-slate-300 bg-white text-slate-700 hover:border-slate-400' }}">{{ $category->trans('name') }}</a>
        @endforeach
    </x-store.chip-row>
    @if ($rootCategory && $categoryGroups->get($rootCategory->id, collect())->isNotEmpty())
        <x-store.chip-row name="children" :label="$rootCategory->trans('name')">
            @foreach (collect([$rootCategory])->merge($categoryGroups->get($rootCategory->id, collect())) as $category)
                <a data-shop-link href="{{ route('shop', $preserved + ['category' => $category->id]) }}" @if($selectedCategory?->id === $category->id) aria-current="page" @endif class="inline-flex min-h-11 shrink-0 items-center whitespace-nowrap rounded-lg border px-4 text-sm font-medium {{ $selectedCategory?->id === $category->id ? 'border-brand-700 bg-brand-700 text-white' : 'border-slate-300 bg-white text-slate-700 hover:border-slate-400' }}">{{ $category->id === $rootCategory->id ? __('store.all') : $category->trans('name') }}</a>
            @endforeach
        </x-store.chip-row>
    @endif
    @php($specChoices = $selectedCategory ? array_filter($facets, fn (array $options, string $facet): bool => count($options) > 1 || filled($specFilters[$facet] ?? null), ARRAY_FILTER_USE_BOTH) : [])
    @if ($specChoices !== [])
        <form data-shop-form action="{{ route('shop') }}" method="GET" class="flex flex-wrap gap-3">
            @foreach (request()->except(['page', 'spec']) as $name => $value)
                @if (is_string($value))<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endif
            @endforeach
            @foreach ($specChoices as $facet => $options)
                <label class="grid gap-1 text-sm font-medium text-slate-600">{{ __('store.spec_'.$facet) }}
                    <select name="spec[{{ $facet }}]" class="min-h-11 min-w-36 rounded-lg border-slate-300 text-slate-900">
                        <option value="">{{ __('store.any') }}</option>
                        @foreach ($options as $value => $option)<option value="{{ $value }}" @selected((string) ($specFilters[$facet] ?? '') === (string) $value)>{{ $option['label'] }}</option>@endforeach
                    </select>
                </label>
            @endforeach
        </form>
    @endif
    <details class="rounded-md border border-slate-200 bg-white px-4 py-2" :open="filterOpen">
        <summary @click.prevent="filterOpen = !filterOpen" class="flex min-h-11 cursor-pointer items-center justify-between font-semibold text-slate-900">{{ __('store.refine_by') }} <span aria-hidden="true">⌄</span></summary>
        <form data-shop-form action="{{ route('shop') }}" method="GET" class="mt-3 grid gap-3 sm:grid-cols-4">
            <input type="hidden" name="section" value="{{ $section }}">
            @if(request('category'))<input type="hidden" name="category" value="{{ request('category') }}">@endif
            @foreach (array_filter($specFilters, 'filled') as $facet => $value)<input type="hidden" name="spec[{{ $facet }}]" value="{{ $value }}">@endforeach
            <label class="grid gap-1 text-sm">{{ __('store.search') }}<input type="search" name="q" value="{{ request('q') }}" class="min-h-11 w-full rounded-lg border-slate-300"></label>
            <label class="grid gap-1 text-sm">{{ __('store.min_price') }}<input type="number" name="min_price" min="0" step="0.01" value="{{ request('min_price') }}" class="min-h-11 w-full rounded-lg border-slate-300" dir="ltr"></label>
            <label class="grid gap-1 text-sm">{{ __('store.max_price') }}<input type="number" name="max_price" min="0" step="0.01" value="{{ request('max_price') }}" class="min-h-11 w-full rounded-lg border-slate-300" dir="ltr"></label>
            <label class="grid gap-1 text-sm">{{ __('store.sort') }}<select name="sort" class="min-h-11 rounded-lg border-slate-300">
                @foreach (['newest' => 'sort_newest', 'price_asc' => 'sort_price_low', 'price_desc' => 'sort_price_high', 'name' => 'sort_name'] as $key => $label)<option value="{{ $key }}" @selected(request('sort','newest') === $key)>{{ __('store.'.$label) }}</option>@endforeach
            </select></label>
            <button type="submit" class="ui-button-primary">{{ __('store.filter') }}</button>
            <a data-shop-link href="{{ route('shop', ['section' => $section]) }}" class="inline-flex min-h-11 items-center font-semibold text-brand-700">{{ __('store.clear_filters') }}</a>
        </form>
    </details>
</div>
