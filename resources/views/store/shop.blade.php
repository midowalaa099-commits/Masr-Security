<x-store.layout>
    <section class="bg-navy-950 text-white">
        <div class="mx-auto max-w-[94rem] px-4 py-8 sm:px-6 sm:py-12 lg:px-8">
            <h1 class="text-3xl font-semibold sm:text-4xl">{{ __('store.shop') }}</h1>
            <p class="mt-3 hidden max-w-[60ch] text-slate-300 sm:block">{{ __('store.shop_intro') }}</p>
            <p class="mt-2 text-sm text-slate-400 sm:mt-3">{{ __('store.free_shipping') }}</p>
        </div>
    </section>
    <div x-data="shopCatalog" @click="navigate($event)" @submit="submit($event)" @change="change($event)" @input.debounce.350ms="change($event)" @keydown.escape.window="filterOpen = false" class="mx-auto grid max-w-[94rem] gap-4 px-4 py-5 sm:px-6 lg:px-8">
        <div x-ref="controls" class="min-w-0">@include('store.shop-controls')</div>
        <div role="status" aria-live="polite" class="text-sm">
            <span x-show="loading" x-cloak>{{ __('catalog.loading') }}</span>
            <div x-show="failed" x-cloak class="rounded-xl bg-amber-50 p-3 text-amber-900">{{ __('catalog.filter_failed') }} <button type="button" @click="retry()" class="min-h-11 underline font-bold">{{ __('catalog.retry') }}</button></div>
        </div>
        <div x-ref="results" class="min-w-0" :aria-busy="loading" :class="loading ? 'opacity-70' : ''">@include('store.shop-results')</div>
        <div x-show="loading && !$refs.results.textContent.trim()" x-cloak aria-hidden="true" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4 motion-reduce:animate-none animate-pulse">
            @for ($skeleton = 0; $skeleton < 4; $skeleton++)
                <div class="ui-panel overflow-hidden"><div class="aspect-[4/3] bg-slate-200"></div><div class="grid gap-3 p-4"><div class="h-4 w-2/3 rounded bg-slate-200"></div><div class="h-6 w-1/2 rounded bg-slate-200"></div></div></div>
            @endfor
        </div>
    </div>
    <x-store.company-support />
</x-store.layout>
