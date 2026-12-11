<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <x-favicon />
    <x-fonts />
    <title>{{ isset($title) ? $title.' — '.__('admin.dashboard').' — '.setting('company_name') : __('admin.dashboard').' — '.setting('company_name') }}</title>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body data-app-shell="admin" class="h-full bg-slate-50 font-sans text-slate-800 antialiased" x-data="{ sidebarOpen: false }">

    <div class="flex min-h-full">
        <!-- Sidebar -->
        <div x-show="sidebarOpen" x-cloak x-transition class="fixed inset-0 z-40 bg-navy-950/60 lg:hidden" @click="sidebarOpen = false"></div>
        <aside
            class="fixed inset-y-0 start-0 z-50 flex w-72 transform flex-col bg-gradient-to-b from-[#0b1631] via-navy-950 to-[#081324] shadow-2xl shadow-slate-950/20 transition-transform lg:static lg:translate-x-0 lg:shadow-none"
            :class="sidebarOpen ? 'translate-x-0' : 'max-lg:-translate-x-full max-lg:rtl:translate-x-full'">

            <div class="flex items-center justify-between gap-3 border-b border-white/10 px-5 py-5">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                    @if (setting('site_logo'))
                        <x-store.image :src="media_url(setting('site_logo'))" alt="{{ setting('company_name') ?: 'MASR Security' }}" class="h-10 max-w-44 object-contain object-start" width="160" height="160" sizes="96px" />
                    @else
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-brand-600">
                            <svg class="h-5 w-5 text-white" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" /></svg>
                        </span>
                        <span class="leading-tight">
                            <span class="block text-sm font-bold text-white">{{ setting('company_name') ?: 'MASR' }}</span>
                            <span class="block text-[10px] font-semibold uppercase tracking-widest text-slate-400">{{ __('admin.dashboard') }}</span>
                        </span>
                    @endif
                </a>
                <button @click="sidebarOpen = false" type="button" class="text-slate-400 hover:text-white lg:hidden" aria-label="Close">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <nav class="mt-2 flex-1 space-y-1 overflow-y-auto px-3 pb-6">
                @php
                    $nav = [
                        ['route' => 'admin.dashboard', 'label' => __('admin.dashboard'), 'icon' => 'grid'],
                        ['route' => 'admin.categories.index', 'label' => __('admin.categories'), 'icon' => 'folder'],
                        ['route' => 'admin.products.index', 'label' => __('admin.products'), 'icon' => 'camera'],
                        ['route' => 'admin.brands.index', 'label' => __('admin.brands'), 'icon' => 'tag'],
                        ['route' => 'admin.pricing.index', 'label' => __('pricing.title'), 'icon' => 'card'],
                        ['route' => 'admin.packages.index', 'label' => __('admin.packages'), 'icon' => 'box'],
                        ['route' => 'admin.orders.index', 'label' => __('admin.orders'), 'icon' => 'cart'],
                        ['route' => 'admin.payments.index', 'label' => __('admin.payments'), 'icon' => 'card'],
                        ['route' => 'admin.quotes.index', 'label' => __('admin.quotes'), 'icon' => 'doc'],
                        ['route' => 'admin.clients.index', 'label' => __('catalog.clients'), 'icon' => 'tag'],
                        ['route' => 'admin.settings.edit', 'label' => __('admin.settings'), 'icon' => 'gear'],
                        ['route' => 'admin.audit-logs.index', 'label' => __('admin.audit_logs'), 'icon' => 'clock'],
                    ];
                    $icons = [
                        'grid' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />',
                        'folder' => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.69-6.44l-2.12-2.12a1.5 1.5 0 00-1.061-.44H4.5A2.25 2.25 0 002.25 6v12a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9a2.25 2.25 0 00-2.25-2.25h-5.379a1.5 1.5 0 01-1.06-.44z" />',
                        'camera' => '<path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z" /><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z" />',
                        'tag' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3.48a3.75 3.75 0 015.304 0l5.648 5.648a3.75 3.75 0 010 5.304l-5.648 5.648a3.75 3.75 0 01-5.304 0L3.92 14.432a3.75 3.75 0 010-5.304l5.648-5.648z" /><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 10.5h.008v.008H10.5V10.5z" />',
                        'box' => '<path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9.75m-9 5.25L3 16.5m9 5.25v-11m0 0l-9-5.25m9 5.25l9-5.25" />',
                        'cart' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007z" />',
                        'card' => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" />',
                        'doc' => '<path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />',
                        'gear' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />',
                        'clock' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />',
                    ];
                @endphp

                @foreach ($nav as $item)
                    <a href="{{ route($item['route']) }}"
                        class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold transition {{ request()->routeIs($item['route']) || request()->routeIs($item['route'].'.*') ? 'bg-brand-600 text-white shadow-lg shadow-brand-950/30 ring-1 ring-white/10' : 'text-slate-300 hover:bg-white/[0.07] hover:text-white' }}">
                        <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">{!! $icons[$item['icon']] !!}</svg>
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>

            <div class="border-t border-white/10 p-3">
                <a href="{{ route('home') }}" target="_blank" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-semibold text-slate-300 hover:bg-white/5 hover:text-white">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" /></svg>
                    {{ __('admin.view_store') }}
                </a>
            </div>
        </aside>

        <!-- Main -->
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/85 shadow-[0_8px_24px_-24px_rgba(15,23,42,0.45)] backdrop-blur-xl">
                <div class="flex h-16 items-center justify-between gap-4 px-4 sm:px-6">
                    <div class="flex items-center gap-3">
                        <button @click="sidebarOpen = true" type="button" class="inline-flex items-center rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden" aria-label="Menu">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
                        </button>
                        <p class="hidden text-xs font-bold tracking-wide text-slate-500 sm:block">
                            @if (isset($title) && $title !== __('admin.dashboard'))
                                {{ __('admin.dashboard') }} <span class="mx-1 text-slate-300">/</span>
                            @endif
                            <span class="text-slate-800">{{ $title ?? __('admin.dashboard') }}</span>
                        </p>
                    </div>

                    <div class="flex items-center gap-3">
                        @if (app()->getLocale() === 'ar')
                            <a href="{{ route('locale.switch', ['locale' => 'en', 'back_to' => request()->getRequestUri()]) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-bold text-slate-600 hover:bg-slate-50" lang="en">English</a>
                        @else
                            <a href="{{ route('locale.switch', ['locale' => 'ar', 'back_to' => request()->getRequestUri()]) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-bold text-slate-600 hover:bg-slate-50" lang="ar" dir="rtl">العربية</a>
                        @endif

                        <div class="hidden items-center gap-2.5 sm:flex">
                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-100 text-sm font-bold text-brand-800">
                                {{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                            </span>
                            <span class="leading-tight">
                                <span class="block text-sm font-semibold text-slate-800">{{ auth()->user()->name }}</span>
                                <span class="block text-[11px] text-slate-400">{{ __('admin.dashboard') }}</span>
                            </span>
                        </div>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-bold text-slate-600 hover:bg-slate-50">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" /></svg>
                                {{ __('admin.logout') }}
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                @if (session('success') || session('error') || session('info'))
                    <div class="mb-6">
                        @if (session('success'))
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                                <span>{{ session('success') }}</span>
                            </div>
                        @endif
                        @if (session('info'))
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800">
                                <span>{{ session('info') }}</span>
                            </div>
                        @endif
                        @if (session('error'))
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                                <span>{{ session('error') }}</span>
                            </div>
                        @endif
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        <ul class="list-inside space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>
