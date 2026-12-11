<x-store.layout>

    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="account-shell">
            @include('account.partials.nav')

            <div class="account-content min-w-0">
                <div class="flex items-center gap-4">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-brand-700 text-white shadow-lg shadow-brand-700/20">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 00-9 0v3.75m-.75 10.125h10.5A2.625 2.625 0 0019.875 18V12.75a2.625 2.625 0 00-2.625-2.625H6.75a2.625 2.625 0 00-2.625 2.625V18a2.625 2.625 0 002.625 2.625z" /></svg>
                    </span>
                    <div>
                        <h1 class="text-3xl font-extrabold tracking-tight text-navy-950 sm:text-4xl">{{ __('store.change_password') }}</h1>
                        <p class="mt-1 text-sm text-slate-500">{{ __('auth_pages.account_security_intro') }}</p>
                    </div>
                </div>

                <div class="mt-6 max-w-2xl overflow-hidden rounded-2xl border border-brand-100 bg-white shadow-sm">
                    <p class="ui-eyebrow border-b border-brand-100 bg-brand-50 px-6 py-4">{{ __('auth_pages.account_security') }}</p>
                    <div class="p-6">
                        @include('profile.partials.update-password-form')
                    </div>
                </div>
            </div>
        </div>
    </div>

</x-store.layout>
