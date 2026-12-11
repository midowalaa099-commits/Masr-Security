@props(['disabled' => false, 'variant' => 'default'])

<input @disabled($disabled) {{ $attributes->merge(['class' => $variant === 'auth'
    ? 'h-11 rounded-xl border-slate-200 bg-white px-3.5 text-sm text-slate-900 shadow-sm transition-colors placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-200'
    : 'min-h-11 rounded-xl border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-brand-500 focus:ring-brand-500 disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-500']) }}>
