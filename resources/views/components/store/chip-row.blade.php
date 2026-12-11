@props(['name', 'label'])

<div x-data="chipScroller" class="flex min-w-0 items-center gap-1" dir="ltr">
    <button type="button" @click="move(-1)" :disabled="!canLeft" aria-label="{{ __('catalog.previous') }}" class="flex min-h-11 min-w-11 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700 disabled:opacity-35">‹</button>
    <nav x-ref="viewport" data-chip-row="{{ $name }}" data-chip-direction="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" aria-label="{{ $label }}" @scroll.passive="update()" class="min-w-0 flex-1 overflow-x-auto overscroll-x-contain py-1" dir="ltr">
        <div x-ref="track" class="flex w-max min-w-full items-center gap-2" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
            {{ $slot }}
        </div>
    </nav>
    <button type="button" @click="move(1)" :disabled="!canRight" aria-label="{{ __('catalog.next') }}" class="flex min-h-11 min-w-11 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700 disabled:opacity-35">›</button>
</div>
