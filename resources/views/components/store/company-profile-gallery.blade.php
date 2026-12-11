@props(['pages'])
<section id="company-profile" class="scroll-mt-24 bg-slate-100">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8"
        x-data="companyProfile({{ Illuminate\Support\Js::from($pages) }}, {{ Illuminate\Support\Js::from(__('company.page_count')) }})">
        <div class="max-w-2xl">
            <span class="ui-eyebrow">{{ __('company.name') }}</span>
            <h2 class="mt-3 text-2xl font-bold text-slate-900 sm:text-3xl">{{ __('company.profile_title') }}</h2>
            <p class="mt-3 text-sm leading-relaxed text-slate-600">{{ __('company.profile_intro') }}</p>
        </div>
        <div class="mt-8 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
            @foreach ($pages as $index => $page)
                <a href="{{ $page['image'] }}" @click.prevent="open({{ $index }}, $el)"
                    aria-label="{{ __('company.open_page', ['number' => $page['number'], 'title' => $page['title']]) }}"
                    class="group overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-600">
                    <x-store.image :src="$page['thumbnail']" :alt="$page['title']" width="440" height="622" loading="lazy" decoding="async" class="aspect-[595/842] w-full object-contain"  />
                    <div class="border-t border-slate-100 p-3">
                        <span class="block text-xs text-slate-500">{{ __('company.page_count', ['number' => $page['number'], 'total' => count($pages)]) }}</span>
                        <span class="mt-1 block text-sm font-semibold text-slate-900 group-hover:text-brand-700">{{ $page['title'] }}</span>
                    </div>
                </a>
            @endforeach
        </div>
        <dialog x-ref="viewer" @close="restoreFocus()" @click="if ($event.target === $el) close()"
            @keydown.right.prevent="move({{ app()->getLocale() === 'ar' ? '-1' : '1' }})"
            @keydown.left.prevent="move({{ app()->getLocale() === 'ar' ? '1' : '-1' }})"
            aria-labelledby="profile-viewer-title"
            class="fixed inset-0 m-auto h-[92dvh] max-h-[92dvh] w-[96vw] max-w-5xl rounded-2xl bg-slate-100 p-0 text-slate-900 shadow-2xl backdrop:bg-navy-950/85">
            <div class="flex h-full flex-col">
                <div class="flex shrink-0 items-center justify-between gap-4 border-b border-slate-200 bg-white px-4 py-3">
                    <div class="min-w-0">
                        <h3 id="profile-viewer-title" class="truncate text-sm font-bold" x-text="page.title"></h3>
                        <p class="mt-1 text-xs text-slate-500" x-text="label" aria-live="polite"></p>
                    </div>
                    <button type="button" @click="close()" autofocus aria-label="{{ __('company.close') }}" class="shrink-0 rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold hover:bg-slate-50">{{ __('company.close_short') }}</button>
                </div>
                <div x-ref="pageScroll" class="min-h-0 flex-1 overflow-auto p-2 sm:p-4">
                    <template x-if="isOpen">
                        <img :src="page.image" :alt="page.title" class="mx-auto block h-auto w-full max-w-3xl rounded-lg bg-white" width="1697" height="2400">
                    </template>
                </div>
                <div class="grid shrink-0 grid-cols-[auto_1fr_auto] items-center gap-2 border-t border-slate-200 bg-white px-3 py-3 sm:px-4">
                    <button type="button" @click="move(-1)" aria-label="{{ __('company.previous') }}" class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold hover:bg-slate-50">{{ __('company.previous_short') }}</button>
                    <a :href="page.image" target="_blank" rel="noopener" class="text-center text-xs font-semibold text-brand-700">{{ __('company.full_size') }}</a>
                    <button type="button" @click="move(1)" aria-label="{{ __('company.next') }}" class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold hover:bg-slate-50">{{ __('company.next_short') }}</button>
                </div>
            </div>
        </dialog>
    </div>
</section>
