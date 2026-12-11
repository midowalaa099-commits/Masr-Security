<x-store.layout>

    <!-- Hero -->
    @php
        $heroImage = setting('hero_image') ? media_url(setting('hero_image')) : $featuredProducts->first()?->firstImageUrl();
        $heroIsBanner = (bool) setting('hero_image');
    @endphp
    <section class="bg-navy-950">
        <div @class([
            'mx-auto grid max-w-[96rem] items-center gap-10 px-4 py-12 sm:px-6 lg:gap-14 lg:px-8 lg:py-20 xl:px-16',
            'lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]' => $heroImage,
        ])>
            <div class="min-w-0">
                <h1 class="max-w-[16ch] text-4xl leading-[1.1] font-semibold text-white sm:text-5xl 2xl:text-6xl [&:lang(ar)]:leading-[1.35]">
                    {{ setting('hero_title_'.app()->getLocale()) ?: 'Professional Security Solutions' }}
                </h1>
                @if (setting('hero_subtitle_'.app()->getLocale()))
                    <p class="mt-6 max-w-[52ch] text-base leading-relaxed text-slate-300 sm:text-lg">
                        {{ setting('hero_subtitle_'.app()->getLocale()) }}
                    </p>
                @endif

                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('shop') }}" class="inline-flex min-h-12 grow items-center justify-center rounded-lg bg-brand-500 px-6 py-3 text-sm font-semibold text-white transition-colors hover:bg-brand-400 sm:grow-0">
                        {{ __('store.shop_now') }}
                    </a>
                    <a href="{{ route('packages.index') }}" class="inline-flex min-h-12 grow items-center justify-center rounded-lg border border-white/25 px-6 py-3 text-sm font-semibold text-white transition-colors hover:border-white/60 sm:grow-0">
                        {{ __('store.packages') }}
                    </a>
                </div>

                <ul class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm text-slate-300">
                    @foreach (['hero_fact_original', 'hero_fact_warranty', 'hero_fact_delivery'] as $fact)
                        <li class="flex items-center gap-2">
                            <svg class="h-4 w-4 shrink-0 text-brand-400" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                            {{ __('store.'.$fact) }}
                        </li>
                    @endforeach
                </ul>
            </div>

            @if ($heroImage)
                {{-- The image sits in a camera-monitor channel: the readout bars stay outside it so uploaded banners are never covered. --}}
                <figure class="min-w-0 overflow-hidden rounded-sm bg-black ring-1 ring-white/10" dir="ltr">
                    <div class="flex items-center justify-between px-3 py-2 text-[0.6875rem] font-medium tabular-nums text-slate-300 sm:text-xs" aria-hidden="true">
                        <span>CH01</span>
                        <span class="flex items-center gap-1.5 text-white">
                            <span class="h-2 w-2 animate-rec-blink rounded-full bg-red-500"></span>REC
                        </span>
                    </div>

                    <x-store.image :src="$heroImage" :priority="true"
                        :alt="setting('hero_title_'.app()->getLocale()) ?: setting('company_name')"
                        :width="$heroIsBanner ? 1440 : 960" :height="$heroIsBanner ? 533 : 720"
                        sizes="(min-width: 1024px) 55vw, 100vw"
                        :class="\Illuminate\Support\Arr::toCssClasses([
                            'block w-full',
                            'h-auto object-contain' => $heroIsBanner,
                            'aspect-[4/3] object-cover' => ! $heroIsBanner,
                        ])" />

                    <div class="px-3 py-2 text-[0.6875rem] font-medium tabular-nums text-slate-300 sm:text-xs" aria-hidden="true">
                        <span data-camera-clock>{{ now('Africa/Cairo')->format('Y-m-d H:i:s') }}</span>
                    </div>
                </figure>
            @endif
        </div>
    </section>

    <!-- Category tiles -->
    @if ($categories->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900">{{ __('store.shop_by_category') }}</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ __('store.category_desc') }}</p>
                </div>
                <a href="{{ route('shop') }}" class="hidden text-sm font-semibold text-brand-700 hover:text-brand-800 sm:inline">
                    {{ __('store.view_all') }} →
                </a>
            </div>

            <div class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4">
                @foreach ($categories as $category)
                    <a href="{{ route('shop', ['category' => $category->id]) }}"
                        class="ui-panel group flex min-w-0 flex-col items-start gap-3 p-4 transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-lg sm:flex-row sm:items-center">
                        @php($tilePhoto = $category->image ? media_url($category->image) : ($categoryPhotos[$category->id] ?? null))
                        @if ($tilePhoto)
                            <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-white ring-1 ring-slate-100 sm:h-16 sm:w-16">
                                <x-store.image :src="$tilePhoto" alt="" width="160" height="160" sizes="64px" loading="lazy" class="h-full w-full object-contain p-1" />
                            </span>
                        @else
                            <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700 group-hover:bg-brand-600 group-hover:text-white">
                                <x-store.category-icon :slug="$category->slug" />
                            </span>
                        @endif
                        <span class="w-full min-w-0 sm:w-auto">
                            <span class="block break-words text-sm leading-5 font-bold text-slate-800 group-hover:text-brand-700">{{ $category->trans('name') }}</span>
                            <span class="mt-0.5 block text-xs text-slate-400">{{ $category->products_count ?? '' }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <!-- Featured products -->
    @if ($featuredProducts->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 pb-14 sm:px-6 lg:px-8">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900">{{ __('store.featured_products') }}</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ __('store.featured_desc') }}</p>
                </div>
                <a href="{{ route('shop') }}" class="hidden text-sm font-semibold text-brand-700 hover:text-brand-800 sm:inline">{{ __('store.view_all') }} →</a>
            </div>

            <div class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($featuredProducts as $product)
                    <x-store.product-card :product="$product" />
                @endforeach
            </div>
        </section>
    @endif

    <!-- CTA strip -->
    <section class="bg-brand-700">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-6 px-4 py-10 sm:px-6 md:flex-row lg:px-8">
            <div class="text-center md:text-start">
                <h2 class="text-2xl font-bold text-white">{{ __('store.cta_title') }}</h2>
                <p class="mt-1 text-sm text-brand-100">{{ __('store.cta_desc') }}</p>
            </div>
            <a href="{{ route('quote.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-white px-6 py-3 text-sm font-bold text-brand-700 shadow-lg transition hover:bg-brand-50">
                {{ __('store.quote') }}
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" /></svg>
            </a>
        </div>
    </section>

    <!-- System builder -->
    <section class="mx-auto max-w-7xl px-4 pt-14 sm:px-6 lg:px-8">
        <a href="{{ route('system-builder') }}" class="ui-panel group flex flex-col items-start justify-between gap-4 p-6 transition hover:border-brand-300 hover:shadow-lg sm:flex-row sm:items-center">
            <span class="flex items-center gap-4">
                <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700 group-hover:bg-brand-600 group-hover:text-white">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75"/></svg>
                </span>
                <span>
                    <span class="block text-lg font-bold text-slate-900 group-hover:text-brand-700">{{ __('store.system_builder') }}</span>
                    <span class="mt-0.5 block text-sm text-slate-500">{{ __('store.builder_cta_desc') }}</span>
                </span>
            </span>
            <span class="text-sm font-semibold text-brand-700">{{ __('store.builder_submit') }} <span class="rtl:-scale-x-100 inline-block" aria-hidden="true">→</span></span>
        </a>
    </section>

    <!-- Featured packages -->
    @if ($featuredPackages->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900">{{ __('store.featured_packages') }}</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ __('store.packages_desc') }}</p>
                </div>
                <a href="{{ route('packages.index') }}" class="hidden text-sm font-semibold text-brand-700 hover:text-brand-800 sm:inline">{{ __('store.view_all') }} →</a>
            </div>

            <div class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($featuredPackages as $package)
                    <x-store.package-card :package="$package" />
                @endforeach
            </div>
        </section>
    @endif

    <!-- Displays -->
    @if ($displays->isNotEmpty())
        <section class="bg-slate-100">
            <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
                <div class="flex items-end justify-between gap-4">
                    <div>
                        <h2 class="text-2xl font-bold text-slate-900">{{ __('store.displays_title') }}</h2>
                        <p class="mt-1 text-sm text-slate-500">{{ __('store.displays_desc') }}</p>
                    </div>
                    <a href="{{ route('shop') }}" class="hidden text-sm font-semibold text-brand-700 hover:text-brand-800 sm:inline">{{ __('store.view_all') }} →</a>
                </div>

                <div class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($displays as $product)
                        <x-store.product-card :product="$product" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if (setting_array('gallery_images'))
        <section class="bg-slate-100">
            <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach (setting_array('gallery_images') as $image)
                        <x-store.image :src="media_url($image)" alt="" class="aspect-square w-full rounded-2xl object-cover shadow-sm"  />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="bg-white">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 lg:grid-cols-[1fr_0.6fr] lg:items-center lg:px-8">
            <div>
                <span class="ui-eyebrow">{{ __('company.eyebrow') }}</span>
                <h2 class="mt-3 text-2xl font-bold text-slate-900 sm:text-3xl">{{ __('company.intro_title') }}</h2>
                <p class="mt-4 text-sm leading-relaxed text-slate-600">{{ __('company.intro') }}</p>
                <p class="mt-4 text-sm leading-relaxed text-slate-600">{{ __('company.team') }}</p>
                <div class="mt-6 flex flex-wrap gap-4">
                    <a href="{{ route('about') }}" class="ui-button-primary">{{ __('company.learn_more') }}</a>
                    <a href="{{ route('about') }}#company-profile" class="inline-flex items-center text-sm font-bold text-brand-700">{{ __('company.view_profile') }}</a>
                </div>
            </div>
            <div class="grid gap-4">
                @foreach (['experience', 'support'] as $topic)
                    <article class="rounded-2xl bg-brand-50 p-6">
                        <h3 class="text-base font-bold text-brand-900">{{ __('company.'.$topic.'_title') }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ __('company.'.$topic) }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <x-store.company-services compact />

    <section class="bg-white">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <h2 class="text-2xl font-bold text-slate-900">{{ __('company.clients_title') }}</h2>
                <a href="{{ route('about') }}#clients" class="text-sm font-bold text-brand-700">{{ __('company.view_clients') }} <span aria-hidden="true">↗</span></a>
            </div>
            <div class="mt-7 grid grid-cols-2 gap-5 sm:grid-cols-3 lg:grid-cols-6">
                @foreach ($clients as $client)
                    <figure class="flex flex-col items-center gap-3 rounded-xl border border-slate-100 p-4">
                        <x-store.image :src="$client['url']" :alt="$client['name']" width="240" height="160" sizes="(min-width: 1024px) 160px, (min-width: 640px) 180px, 45vw" loading="lazy" class="h-20 w-full object-contain mix-blend-multiply"  />
                        <figcaption class="text-center text-xs font-medium text-slate-600">{{ $client['name'] }}</figcaption>
                    </figure>
                @endforeach
            </div>
        </div>
    </section>
    <x-store.company-support />
</x-store.layout>
