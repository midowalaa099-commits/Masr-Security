@props(['entity', 'records', 'categories' => [], 'brands' => []])
@php($filters = request()->only(['search', 'status', 'category', 'brand', 'pricing']))
<div x-data="catalogSelection(@js(['entity' => $entity, 'filters' => $filters, 'pageIds' => $records->modelKeys(), 'total' => $records->total()]))" class="ui-panel mb-4 p-4">
    <form id="catalog-bulk-form" method="POST" action="{{ route('admin.catalog.preview') }}" class="flex flex-wrap items-center gap-3">
        @csrf <input type="hidden" name="entity" value="{{ $entity }}">
        <input type="hidden" name="selection" value="selected" :value="allMatching ? 'all_matching' : 'selected'">
        @foreach($filters as $key => $value)<input type="hidden" name="filters[{{ $key }}]" value="{{ $value }}">@endforeach
        <template x-for="id in selected" :key="id"><input type="hidden" name="ids[]" :value="id"></template>
        <label class="flex min-h-11 items-center gap-2"><input type="checkbox" @change="togglePage($event.target.checked)" :checked="allMatching || pageIds.every(id => selected.includes(id))">{{ __('catalog.select_page') }}</label>
        <span x-cloak x-text="count + ' {{ __('catalog.selected') }}'" role="status"></span>
        <button type="button" @click="selectAll()" class="min-h-11 text-sm font-bold text-brand-700">{{ __('catalog.select_all_matching', ['count' => $records->total()]) }}</button>
        <button type="button" @click="clear()" class="min-h-11 text-sm text-slate-500">{{ __('catalog.clear_selection') }}</button>
        <select name="action" x-model="action" required class="min-h-11 rounded-xl border-slate-200">
            <option value="">{{ __('catalog.choose_action') }}</option>
            @foreach($entity === 'products' ? ['active','inactive','draft','delete','category','brand','pricing'] : ['active','inactive','delete'] as $action)<option value="{{ $action }}">{{ __('catalog.action_'.$action) }}</option>@endforeach
        </select>
        @if($entity === 'products')
            <select name="value" x-show="action === 'category'" :disabled="action !== 'category'" x-cloak class="min-h-11 rounded-xl border-slate-200"><option value="">{{ __('admin.categories') }}</option>@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->trans('name') }}</option>@endforeach</select>
            <select name="value" x-show="action === 'brand'" :disabled="action !== 'brand'" x-cloak class="min-h-11 rounded-xl border-slate-200"><option value="">{{ __('admin.brands') }}</option>@foreach($brands as $brand)<option value="{{ $brand->name }}">{{ $brand->name }}</option>@endforeach</select>
        @endif
        <button type="submit" class="ui-button-primary" :disabled="count === 0 || !action">{{ __('catalog.preview') }}</button>
    </form>
</div>
