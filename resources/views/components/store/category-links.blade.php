@props(['categories', 'depth' => 0])

<ul class="{{ $depth ? 'ps-5' : 'divide-y divide-slate-100' }}">
    @foreach ($categories as $category)
        <li>
            <a href="{{ route('shop', ['category' => $category->id]) }}" class="flex min-h-11 items-center gap-3 rounded-xl px-3 py-2 text-sm transition hover:bg-brand-50 hover:text-brand-700 {{ $depth ? 'text-slate-600' : 'font-bold text-slate-800' }}">
                @if ($depth === 0)
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700"><x-store.category-icon :slug="$category->slug" /></span>
                @endif
                <span>{{ $category->trans('name') }}</span>
            </a>
            @if ($category->children->isNotEmpty())
                <x-store.category-links :categories="$category->children" :depth="$depth + 1" />
            @endif
        </li>
    @endforeach
</ul>
