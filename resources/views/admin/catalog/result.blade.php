<x-admin.layout :title="__('catalog.completed')">
    <div x-data="catalogCompleted(@js($result['entity']))"></div>
    <h1 class="text-2xl font-bold">{{ __('catalog.completed') }}</h1>
    @if($result['already_applied'] ?? false)<p class="my-3">{{ __('catalog.already_applied') }}</p>@endif
    @foreach($result['cleanup_failures'] ?? [] as $key)<p class="my-3 rounded-lg bg-amber-50 p-3">{{ __('catalog.cleanup_failed') }}: {{ $key }}</p>@endforeach
    <div class="ui-panel mt-5 overflow-x-auto"><table class="w-full text-sm"><tbody>@foreach($result['results'] as $row)<tr class="border-b border-slate-100"><td class="p-3">{{ $row['name'] }}</td><td class="p-3">{{ $row['reason'] ?? __('catalog.applied') }}</td></tr>@endforeach</tbody></table></div>
    <a href="{{ route('admin.'.$result['entity'].'.index') }}" class="ui-button-primary mt-5">{{ __('catalog.back') }}</a>
</x-admin.layout>
