<x-store.layout>

    <!-- Hero -->
    <section class="relative isolate overflow-hidden bg-navy-950">
        <div class="absolute inset-0" aria-hidden="true">
            <div class="absolute -start-32 -top-32 h-96 w-96 rounded-full bg-brand-600/20 blur-3xl"></div>
            <div class="absolute -end-24 bottom-0 h-80 w-80 rounded-full bg-brand-500/15 blur-3xl"></div>
            <svg class="absolute inset-0 h-full w-full text-white/[0.025]" fill="none" stroke="currentColor" stroke-width="1">
                <pattern id="hero-grid" x="0" y="0" width="48" height="48" patternUnits="userSpaceOnUse">
                    <path d="M48 0H0v48" />
                </pattern>
                <rect width="100%" height="100%" fill="url(#hero-grid)" />
            </svg>
        </div>

        <div class="relative mx-auto grid max-w-[96rem] items-center gap-10 px-4 py-12 sm:px-6 lg:grid-cols-2 lg:gap-12 lg:px-8 lg:py-20 xl:px-16">
            <div class="min-w-0">
                <h1 class="max-w-2xl text-4xl font-extrabold leading-[1.12] tracking-tight text-white sm:text-5xl 2xl:text-6xl">
                    {{ setting('hero_title_'.app()->getLocale()) ?: 'Professional Security Solutions' }}
                </h1>
                <p class="mt-6 max-w-lg text-base leading-relaxed text-slate-300 sm:text-lg">
                    {{ setting('hero_subtitle_'.app()->getLocale()) }}
                </p>

                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('shop') }}" class="inline-flex min-h-13 grow items-center justify-center gap-3 rounded-xl bg-brand-500 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-brand-500/20 transition hover:-translate-y-0.5 hover:bg-brand-600 sm:grow-0">
                        {{ __('store.shop_now') }}
                        <svg class="h-4 w-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" /></svg>
                    </a>
                    <a href="{{ route('packages.index') }}" class="inline-flex min-h-13 grow items-center justify-center gap-2 rounded-xl border border-white/25 bg-white/5 px-6 py-3 text-sm font-bold text-white transition hover:border-white/50 hover:bg-white/10 sm:grow-0">
                        {{ __('store.packages') }}
                    </a>
                </div>

                <dl class="mt-10 grid max-w-xl grid-cols-3 gap-4 border-t border-white/15 pt-6">
                    <div>
                        <dt class="text-[clamp(0.875rem,4.5vw,1.125rem)] font-extrabold text-white sm:text-2xl">{{ __('store.stat_original_value') }}</dt>
                        <dd class="mt-1 text-xs text-slate-400">{{ __('store.stat_original') }}</dd>
                    </div>
                    <div class="sm:border-s sm:border-white/15 sm:ps-4">
                        <dt class="text-[clamp(0.875rem,4.5vw,1.125rem)] font-extrabold text-white sm:text-2xl">{{ __('store.stat_warranty_value') }}</dt>
                        <dd class="mt-1 text-xs text-slate-400">{{ __('store.stat_warranty') }}</dd>
                    </div>
                    <div class="sm:border-s sm:border-white/15 sm:ps-4">
                        <dt class="text-[clamp(0.875rem,4.5vw,1.125rem)] font-extrabold text-white sm:text-2xl">{{ __('store.stat_delivery_value') }}</dt>
                        <dd class="mt-1 text-xs text-slate-400">{{ __('store.stat_delivery') }}</dd>
                    </div>
                </dl>
            </div>

            <div class="min-w-0">
                @if (setting('hero_image'))
                    <div class="relative isolate mx-auto w-full">
                        <div class="absolute -inset-4 -z-10 rounded-full bg-brand-500/20 blur-3xl" aria-hidden="true"></div>
                        <div class="rounded-2xl border border-brand-300/25 bg-gradient-to-br from-white/10 to-white/[0.02] p-1.5 shadow-2xl shadow-black/30 sm:rounded-3xl sm:p-2">
                            <x-store.image :src="media_url(setting('hero_image'))" width="1440" height="533" sizes="(min-width: 1024px) 50vw, 100vw" :alt="setting('hero_title_'.app()->getLocale())" class="block h-auto w-full rounded-xl object-contain sm:rounded-2xl" :priority="true" />
                        </div>
                    </div>
                @elseif (($featuredProducts ?? null) && $featuredProducts->first()?->firstImageUrl())
                    <div class="relative mx-auto hidden max-w-md rotate-2 rounded-3xl border border-white/10 bg-white/5 p-3 shadow-2xl backdrop-blur lg:block">
                        <x-store.image :src="$featuredProducts->first()->firstImageUrl()" :alt="$featuredProducts->first()->trans('name')"
                            class="aspect-[4/3] w-full rounded-2xl object-cover" />
                        <div class="absolute -bottom-4 -start-4 rounded-2xl bg-white px-4 py-3 shadow-xl">
                            <span class="block text-xs text-slate-400">{{ $featuredProducts->first()->trans('name') }}</span>
                            <span class="text-lg font-extrabold text-brand-800">{{ money($featuredProducts->first()->displayPrice()) }}</span>
                        </div>
                    </div>
                @else
                    <div class="relative mx-auto hidden max-w-md rounded-3xl border border-white/10 bg-gradient-to-br from-brand-600/30 to-brand-900/40 p-8 backdrop-blur lg:block">
                        <svg class="mx-auto h-32 w-32 text-white/60" fill="none" stroke="currentColor" stroke-width="1" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" /></svg>
                        <p class="mt-4 text-center text-sm text-slate-300">{{ __('store.hero_tagline') }}</p>
                    </div>
                @endif
            </div>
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
                        <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700 group-hover:bg-brand-600 group-hover:text-white">
                            <x-store.category-icon :slug="$category->slug" />
                        </span>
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
