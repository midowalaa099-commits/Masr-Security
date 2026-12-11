{{-- Readex Pro is self-hosted through Vite (see resources/css/theme.css); preload the subset the current locale renders first. --}}
<link rel="preload" as="font" type="font/woff2" crossorigin href="{{ Vite::asset(app()->getLocale() === 'ar' ? 'resources/fonts/readex-pro/readex-pro-arabic.woff2' : 'resources/fonts/readex-pro/readex-pro-latin.woff2') }}">
