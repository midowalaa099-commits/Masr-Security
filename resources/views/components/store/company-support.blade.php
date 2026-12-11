<aside {{ $attributes->merge(['class' => 'mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8']) }}>
    <div class="flex flex-col gap-6 rounded-2xl border border-brand-100 bg-brand-50 p-6 sm:p-8 lg:flex-row lg:items-center lg:justify-between">
        <div class="max-w-2xl">
            <h2 class="text-xl font-bold text-slate-900">{{ __('company.project_title') }}</h2>
            <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ __('company.project_text') }}</p>
        </div>
        <div class="flex shrink-0 flex-wrap items-center gap-4">
            <a href="{{ route('quote.create') }}" class="ui-button-primary">{{ __('company.talk_to_team') }}</a>
            <a href="{{ route('about') }}#team" class="text-sm font-bold text-brand-700">{{ __('company.learn_more') }}</a>
        </div>
    </div>
</aside>
