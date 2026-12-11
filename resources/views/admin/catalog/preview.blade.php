<x-admin.layout :title="__('catalog.preview')">
    <h1 class="text-2xl font-bold">{{ __('catalog.preview') }} · {{ __('catalog.action_'.$preview['action']) }}</h1>
    <p class="my-4">{{ __('catalog.selected_count', ['count' => count($preview['rows'])]) }}</p>
    @if($preview['action'] === 'delete')<p class="mb-4 rounded-xl bg-rose-50 p-4 text-rose-800">{{ __('catalog.delete_warning') }}</p>@endif
    @if($preview['value'])<p class="mb-4">{{ __('catalog.target') }}: {{ $preview['value_label'] }}</p>@endif
    <div class="ui-panel overflow-x-auto"><table class="w-full text-sm"><thead><tr><th class="p-3 text-start">{{ __('admin.products') }}</th><th class="p-3 text-start">{{ __('admin.status') }}</th></tr></thead><tbody>
        @foreach($preview['rows'] as $row)<tr class="border-t border-slate-100"><td class="p-3">{{ $row['name'] }} <span class="text-slate-500">{{ $row['sku'] }}</span></td><td class="p-3">{{ $row['reason'] ?? __('catalog.ready') }}</td></tr>@endforeach
    </tbody></table></div>
    <form action="{{ route('admin.catalog.apply') }}" method="POST" class="mt-5 grid gap-3" x-data="{ sending: false }" @submit="sending = true">
        @csrf <input type="hidden" name="token" value="{{ $preview['token'] }}">
        <label class="flex min-h-11 items-center gap-3"><input type="checkbox" name="confirm" value="1" required> {{ __('catalog.confirm_review') }}</label>
        <div class="flex gap-3"><button type="submit" :disabled="sending" class="ui-button-primary disabled:opacity-50">{{ __('catalog.apply') }}</button><a href="{{ route('admin.'.$preview['entity'].'.index') }}" class="inline-flex min-h-11 items-center">{{ __('catalog.cancel') }}</a></div>
    </form>
</x-admin.layout>
