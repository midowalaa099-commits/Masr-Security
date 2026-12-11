<x-store.layout :title="__('store.about')">
    <section class="relative isolate overflow-hidden bg-navy-950">
        <div class="absolute -end-20 -top-32 -z-10 h-96 w-96 rounded-full bg-brand-500/20 blur-3xl" aria-hidden="true"></div>
        <div class="mx-auto grid max-w-7xl items-center gap-10 px-4 py-14 sm:px-6 lg:grid-cols-[1fr_0.6fr] lg:px-8 lg:py-20">
            <div>
                <span class="ui-eyebrow text-brand-300">{{ __('company.eyebrow') }}</span>
                <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">{{ __('company.name') }}</h1>
                <p class="mt-4 max-w-2xl text-base leading-relaxed text-slate-300">{{ __('company.intro') }}</p>
                <div class="mt-7 flex flex-wrap gap-4">
                    <a href="{{ route('quote.create') }}" class="ui-button-primary">{{ __('store.quote') }}</a>
                    <a href="#company-profile" class="inline-flex items-center rounded-xl border border-white/20 px-5 py-3 text-sm font-bold text-white hover:bg-white/10">{{ __('company.view_profile') }}</a>
                </div>
                <dl class="mt-9 flex flex-wrap gap-8 border-t border-white/10 pt-6">
                    <div><dt class="text-2xl font-extrabold text-white">2017</dt><dd class="mt-1 text-xs text-slate-400">{{ __('company.journey_label') }}</dd></div>
                    <div><dt class="text-2xl font-extrabold text-white">{{ __('company.experience_title') }}</dt><dd class="mt-1 text-xs text-slate-400">{{ __('company.experience_label') }}</dd></div>
                </dl>
            </div>
            <a href="#company-profile" class="mx-auto block w-52 -rotate-3 rounded-2xl border border-white/20 bg-white/5 p-2 shadow-2xl transition hover:rotate-0 sm:w-64">
                <x-store.image :src="$profilePages[0]['thumbnail']" :alt="__('company.view_profile')" width="440" height="622" class="w-full rounded-xl" :priority="true"  />
            </a>
        </div>
    </section>

    <section class="mx-auto grid max-w-7xl gap-8 px-4 py-14 sm:px-6 lg:grid-cols-2 lg:px-8">
        <div>
            <span class="ui-eyebrow">{{ __('store.about') }}</span>
            <h2 class="mt-3 text-2xl font-bold text-slate-900">{{ __('company.intro_title') }}</h2>
            <div class="mt-4 space-y-4 text-sm leading-relaxed text-slate-600">
                <p>{{ __('store.about_company_intro') }}</p>
                <p>{{ __('store.about_company_service') }}</p>
                <p>{{ __('company.experience') }}</p>
            </div>
        </div>
        <div class="rounded-2xl bg-brand-50 p-7 sm:p-9">
            <h2 class="text-2xl font-bold text-brand-900">{{ __('company.vision_title') }}</h2>
            <p class="mt-4 text-base leading-relaxed text-brand-900/80">{{ __('company.vision') }}</p>
            <p class="mt-6 border-t border-brand-200 pt-5 text-sm font-bold text-brand-700">{{ __('company.eyebrow') }}</p>
        </div>
        <div class="grid gap-4 sm:grid-cols-2 lg:col-span-2 lg:grid-cols-4">
            @foreach (['genuine', 'delivery', 'installation', 'prices'] as $feature)
                <div class="ui-panel p-5">
                    <h3 class="text-sm font-bold text-slate-900">{{ __('store.about_'.$feature.'_title') }}</h3>
                    <p class="mt-2 text-xs leading-relaxed text-slate-500">{{ __('store.about_'.$feature.'_desc') }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <div class="bg-white"><x-store.company-services /></div>

    <section id="displays" class="scroll-mt-24 bg-navy-950">
        <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <span class="ui-eyebrow text-brand-300">Hikvision</span>
                <h2 class="mt-3 text-2xl font-bold text-white sm:text-3xl">{{ __('company.displays_title') }}</h2>
                <p class="mt-3 text-sm leading-relaxed text-slate-300">{{ __('company.displays_intro') }}</p>
            </div>
            <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach (__('company.display_features') as $feature)
                    <article class="rounded-xl border border-white/10 bg-white/5 p-5">
                        <h3 class="font-bold text-white">{{ $feature['title'] }}</h3>
                        <p class="mt-3 text-sm leading-relaxed text-slate-300">{{ $feature['description'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section id="clients" class="scroll-mt-24 mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <h2 class="text-2xl font-bold text-slate-900 sm:text-3xl">{{ __('company.clients_title') }}</h2>
        <p class="mt-3 max-w-2xl text-sm leading-relaxed text-slate-600">{{ __('company.clients_intro') }}</p>
        @foreach ($clientGroups as $sector => $clients)
            <div class="mt-8">
                <h3 class="text-base font-bold text-slate-800">{{ __('company.'.$sector) }}</h3>
                <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
                    @foreach ($clients as $client)
                        <figure class="ui-panel flex flex-col items-center justify-between gap-4 p-4">
                            <x-store.image :src="$client['url']" :alt="$client['name']" width="240" height="160" sizes="(min-width: 1024px) 160px, (min-width: 640px) 180px, 45vw" loading="lazy" decoding="async" class="h-24 w-full object-contain mix-blend-multiply"  />
                            <figcaption class="text-center text-xs font-semibold leading-relaxed text-slate-600">{{ $client['name'] }}</figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        @endforeach
    </section>

    <section id="team" class="scroll-mt-24 bg-white">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 py-14 sm:px-6 lg:grid-cols-2 lg:px-8">
            <div>
                <span class="ui-eyebrow">{{ __('company.name') }}</span>
                <h2 class="mt-3 text-2xl font-bold text-slate-900 sm:text-3xl">{{ __('company.team_title') }}</h2>
                <p class="mt-4 text-sm leading-relaxed text-slate-600">{{ __('company.team') }}</p>
            </div>
            <div class="space-y-4">
                @foreach (['training', 'support'] as $topic)
                    <article class="rounded-xl bg-slate-50 p-6">
                        <h3 class="text-base font-bold text-slate-900">{{ __('company.'.$topic.'_title') }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ __('company.'.$topic) }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <x-store.company-profile-gallery :pages="$profilePages" />
    <x-store.company-support />
</x-store.layout>
