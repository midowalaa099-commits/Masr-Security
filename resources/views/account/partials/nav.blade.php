<aside class="account-sidebar">
    <div class="account-identity">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-white/20 bg-white/10 text-lg font-bold" aria-hidden="true">
            {{ mb_substr(auth()->user()->name, 0, 1) }}
        </span>
        <div class="min-w-0">
            <p class="text-xs font-semibold text-brand-200">{{ __('store.account') }}</p>
            <p class="mt-1 break-words text-sm font-bold">{{ auth()->user()->name }}</p>
        </div>
    </div>
    <nav aria-label="{{ __('store.account') }}" class="grid grid-cols-2 gap-1 p-3 lg:grid-cols-1">
        <a href="{{ route('account.dashboard') }}"
            @if (request()->routeIs('account.dashboard')) aria-current="page" @endif
            class="flex min-h-11 items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-semibold {{ request()->routeIs('account.dashboard') ? 'bg-brand-700 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50' }}">
            <svg class="h-4 w-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" /></svg>
            {{ __('store.account') }}
        </a>
        <a href="{{ route('account.orders') }}"
            @if (request()->routeIs('account.orders*')) aria-current="page" @endif
            class="flex min-h-11 items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-semibold {{ request()->routeIs('account.orders*') ? 'bg-brand-700 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50' }}">
            <svg class="h-4 w-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
            {{ __('store.orders') }}
        </a>
        <a href="{{ route('account.edit') }}"
            @if (request()->routeIs('account.edit')) aria-current="page" @endif
            class="flex min-h-11 items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-semibold {{ request()->routeIs('account.edit') ? 'bg-brand-700 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50' }}">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6.75a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.25a7.5 7.5 0 0115 0" /></svg>
            {{ __('auth_pages.account_details') }}
        </a>
        <a href="{{ route('account.password') }}"
            @if (request()->routeIs('account.password')) aria-current="page" @endif
            class="group flex min-h-11 items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ request()->routeIs('account.password') ? 'bg-brand-700 text-white shadow-sm' : 'text-slate-600 hover:bg-brand-50 hover:text-brand-700' }}">
            <svg class="h-4 w-4 shrink-0 transition group-hover:scale-110" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 00-9 0v3.75m-.75 10.125h10.5A2.625 2.625 0 0019.875 18V12.75a2.625 2.625 0 00-2.625-2.625H6.75a2.625 2.625 0 00-2.625 2.625V18a2.625 2.625 0 002.625 2.625z" /></svg>
            {{ __('store.change_password') }}
        </a>
        <a href="{{ route('quote.create') }}"
            @if (request()->routeIs('quote.*')) aria-current="page" @endif
            class="flex min-h-11 items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-semibold {{ request()->routeIs('quote.*') ? 'bg-brand-700 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50' }}">
            <svg class="h-4 w-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" /></svg>
            {{ __('store.quote') }}
        </a>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="flex w-full min-h-11 items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-500 hover:bg-rose-50 hover:text-rose-600">
                <svg class="h-4 w-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" /></svg>
                {{ __('store.logout') }}
            </button>
        </form>
    </nav>
</aside>
