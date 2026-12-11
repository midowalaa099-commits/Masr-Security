{{-- Storefront pagination: light in every colour scheme, translated, and arrow icons that flip in RTL. --}}
@if ($paginator->hasPages())
    @php
        $itemClass = 'inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border px-3 text-sm font-medium tabular-nums transition-colors';
        $idleClass = 'border-slate-300 bg-white text-slate-700 hover:border-brand-300 hover:text-brand-700';
        $disabledClass = 'border-slate-200 bg-white text-slate-300';
        $arrowPath = 'M15.75 19.5 8.25 12l7.5-7.5';
    @endphp

    <nav role="navigation" aria-label="{{ __('store.pagination') }}" class="flex flex-col items-center gap-4 sm:flex-row sm:justify-between">
        <p class="text-sm text-slate-600 tabular-nums">
            {{ __('store.pagination_summary', ['from' => number_format($paginator->firstItem()), 'to' => number_format($paginator->lastItem()), 'total' => number_format($paginator->total())]) }}
        </p>

        <div class="flex items-center gap-1.5">
            @if ($paginator->onFirstPage())
                <span class="{{ $itemClass }} {{ $disabledClass }}" aria-disabled="true" aria-label="{{ __('store.previous_page') }}">
                    <svg class="h-4 w-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $arrowPath }}" /></svg>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $itemClass }} {{ $idleClass }}" aria-label="{{ __('store.previous_page') }}">
                    <svg class="h-4 w-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $arrowPath }}" /></svg>
                </a>
            @endif

            {{-- Small screens get "page x of y" instead of the full list of numbers. --}}
            <span class="px-2 text-sm text-slate-600 tabular-nums sm:hidden">{{ __('store.page_of', ['page' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}</span>

            <div class="hidden items-center gap-1.5 sm:flex">
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="px-1 text-sm text-slate-400" aria-hidden="true">{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="{{ $itemClass }} border-brand-700 bg-brand-700 text-white">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="{{ $itemClass }} {{ $idleClass }}" aria-label="{{ __('store.go_to_page', ['page' => $page]) }}">{{ $page }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            </div>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $itemClass }} {{ $idleClass }}" aria-label="{{ __('store.next_page') }}">
                    <svg class="h-4 w-4 rotate-180 rtl:rotate-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $arrowPath }}" /></svg>
                </a>
            @else
                <span class="{{ $itemClass }} {{ $disabledClass }}" aria-disabled="true" aria-label="{{ __('store.next_page') }}">
                    <svg class="h-4 w-4 rotate-180 rtl:rotate-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $arrowPath }}" /></svg>
                </span>
            @endif
        </div>
    </nav>
@endif
