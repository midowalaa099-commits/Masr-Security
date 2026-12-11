<x-admin.layout :title="__('catalog.clients')">
    <h1 class="mb-5 text-2xl font-bold">{{ __('catalog.clients') }} · {{ $client ? __('admin.edit') : __('admin.add_new') }}</h1>
    <form method="POST" enctype="multipart/form-data" action="{{ $client ? route('admin.clients.update', $client['id']) : route('admin.clients.store') }}" class="ui-panel grid gap-5 p-5" x-data="{ sending: false }" @submit="sending = true">
        @csrf @if($client) @method('PUT') @endif
        <input type="hidden" name="version" value="{{ old('version', $version) }}">
        @foreach(['name_en', 'name_ar'] as $field)<label class="grid gap-2 font-bold">{{ __('admin.'.$field) }}<input type="text" name="{{ $field }}" required maxlength="255" value="{{ old($field, $client[$field] ?? '') }}" class="rounded-xl border-slate-200 min-h-11"></label>@endforeach
        @if($client)<x-store.image :src="media_url($client['logo'])" alt="" class="h-32 max-w-64 object-contain" width="160" height="160" sizes="96px" />@endif
        <label class="grid gap-2 font-bold">{{ __('catalog.logo') }}<input type="file" name="logo" accept="image/jpeg,image/png,image/webp" @required(!$client) class="min-h-11"> <span class="text-sm font-normal text-slate-500">JPEG / PNG / WebP · 3 MB</span></label>
        <label class="grid gap-2 font-bold">{{ __('catalog.sector') }}<select name="sector" class="rounded-xl border-slate-200 min-h-11">@foreach(['general','healthcare','education','sports'] as $sector)<option value="{{ $sector }}" @selected(old('sector', $client['sector'] ?? 'general') === $sector)>{{ __('company.sectors.'.$sector) }}</option>@endforeach</select></label>
        <label class="grid gap-2 font-bold">{{ __('admin.sort_order') }}<input type="number" name="sort_order" min="0" max="100000" value="{{ old('sort_order', $client['sort_order'] ?? 100) }}" required class="rounded-xl border-slate-200 min-h-11"></label>
        <label class="grid gap-2">{{ __('catalog.source') }}<input type="url" name="source_url" value="{{ old('source_url', $client['source_url'] ?? '') }}" class="rounded-xl border-slate-200 min-h-11"></label>
        <input type="hidden" name="active" value="0"><label class="flex min-h-11 gap-3 items-center"><input name="active" type="checkbox" value="1" @checked(old('active', $client['active'] ?? true))>{{ __('admin.status_active') }}</label>
        <input type="hidden" name="homepage" value="0"><label class="flex min-h-11 gap-3 items-center"><input name="homepage" type="checkbox" value="1" @checked(old('homepage', $client['homepage'] ?? false))>{{ __('catalog.on_homepage') }}</label>
        <button type="submit" :disabled="sending" class="ui-button-primary disabled:opacity-50">{{ __('admin.save') }}</button>
    </form>
</x-admin.layout>
