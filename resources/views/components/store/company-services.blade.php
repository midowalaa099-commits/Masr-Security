@props(['compact' => false])
<section id="services" {{ $attributes->merge(['class' => 'scroll-mt-24 mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8']) }}>
    <div class="flex flex-wrap items-end justify-between gap-5">
        <div class="max-w-2xl">
            <span class="ui-eyebrow">{{ __('company.eyebrow') }}</span>
            <h2 class="mt-3 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{{ __('company.services_title') }}</h2>
            <p class="mt-3 text-sm leading-relaxed text-slate-600">{{ __('company.services_intro') }}</p>
        </div>
        @if ($compact)
            <a href="{{ route('about') }}#services" class="text-sm font-bold text-brand-700 hover:text-brand-900">{{ __('company.explore_services') }} <span aria-hidden="true">↗</span></a>
        @endif
    </div>
    <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach (__('company.services') as $key => $service)
            <article class="ui-panel p-5 sm:p-6">
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-brand-50 text-xs font-extrabold text-brand-700" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                <h3 class="mt-4 text-base font-bold text-slate-900">{{ $service['title'] }}</h3>
                <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $service['description'] }}</p>
            </article>
        @endforeach
    </div>
</section>
