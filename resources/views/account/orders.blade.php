<x-store.layout>

    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="account-shell">
            @include('account.partials.nav')

            <div class="account-content min-w-0">
                <h1 class="text-3xl font-extrabold tracking-tight text-navy-950 sm:text-4xl">{{ __('store.orders') }}</h1>
                <p class="mt-2 text-sm leading-6 text-slate-600">{{ __('store.orders_intro') }}</p>

                @if ($orders->isEmpty())
                    <div class="account-empty mt-6">
                        <span class="flex h-20 w-20 items-center justify-center rounded-3xl border border-brand-100 bg-white text-brand-600 shadow-sm" aria-hidden="true">
                            <svg class="h-10 w-10" fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                        </span>
                        <div class="max-w-sm">
                            <h2 class="text-xl font-bold text-navy-950">{{ __('store.no_orders_yet') }}</h2>
                            <p class="mt-2 text-sm leading-6 text-slate-600">{{ __('store.orders_empty_intro') }}</p>
                        </div>
                        <a href="{{ route('shop') }}" class="ui-button-primary mt-2 text-sm">
                            {{ __('store.shop_now') }}
                            <svg class="h-4 w-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" /></svg>
                        </a>
                    </div>
                @else
                    <div class="mt-6">
                        @include('account.partials.orders-table', ['orders' => $orders])
                    </div>
                    <div class="mt-8">
                        {{ $orders->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

</x-store.layout>
