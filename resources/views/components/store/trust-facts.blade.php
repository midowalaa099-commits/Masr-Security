<ul {{ $attributes->merge(['class' => 'space-y-2 border-t border-slate-200 pt-6 text-sm text-slate-600']) }}>
    @foreach (['hero_fact_original', 'hero_fact_warranty', 'hero_fact_delivery'] as $fact)
        <li class="flex items-center gap-2">
            <svg class="h-4 w-4 shrink-0 text-brand-600" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
            {{ __('store.'.$fact) }}
        </li>
    @endforeach
</ul>
