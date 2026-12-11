<x-store.layout>

    <section class="bg-navy-950">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 lg:py-16">
            <h1 class="text-3xl font-semibold text-white sm:text-4xl">{{ __('store.system_builder') }}</h1>
            <p class="mt-3 max-w-[60ch] text-sm leading-relaxed text-slate-300 sm:text-base">{{ __('store.builder_desc') }}</p>
        </div>
    </section>

    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:px-6 sm:py-12 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] lg:px-8">
        <form method="GET" action="{{ route('system-builder') }}" class="ui-panel grid content-start gap-5 p-5 sm:p-6">
            <label class="grid gap-1.5 text-sm font-medium text-slate-700">
                {{ __('store.builder_cameras') }}
                <input type="number" name="cameras" min="1" max="{{ \App\Services\SystemBuilder::MAX_CAMERAS }}" required value="{{ $input['cameras'] ?? 4 }}" dir="ltr"
                    class="min-h-11 w-full rounded-lg border-slate-300 text-base tabular-nums focus:border-brand-500 focus:ring-brand-500">
            </label>

            <fieldset class="grid gap-2">
                <legend class="mb-1.5 text-sm font-medium text-slate-700">{{ __('store.builder_type') }}</legend>
                @foreach (['ip' => 'builder_type_ip', 'analog' => 'builder_type_analog'] as $type => $label)
                    <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-lg border border-slate-300 bg-white px-3 text-sm has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                        <input type="radio" name="type" value="{{ $type }}" @checked(($recommendation['type'] ?? $input['type'] ?? 'ip') === $type) class="text-brand-600 focus:ring-brand-500">
                        {{ __('store.'.$label) }}
                    </label>
                @endforeach
            </fieldset>

            <label class="grid gap-1.5 text-sm font-medium text-slate-700">
                {{ __('store.builder_camera') }}
                <select name="camera" class="min-h-11 w-full rounded-lg border-slate-300 text-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">{{ __('store.builder_camera_none') }}</option>
                    @foreach ($cameraOptions as $type => $cameras)
                        @if ($cameras->isNotEmpty())
                            <optgroup label="{{ __('store.builder_type_'.$type) }}">
                                @foreach ($cameras as $camera)
                                    <option value="{{ $camera->id }}" @selected((int) ($input['camera'] ?? 0) === $camera->id)>{{ $camera->trans('name') }} · {{ money($camera->displayPrice()) }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                    @endforeach
                </select>
                <span class="text-xs font-normal text-slate-500">{{ __('store.builder_camera_hint') }}</span>
            </label>

            <button type="submit" class="ui-button-primary min-h-12">{{ __('store.builder_submit') }}</button>
        </form>

        <div class="min-w-0">
            @if ($recommendation)
                <section class="ui-panel overflow-hidden">
                    <h2 class="border-b border-slate-100 px-5 py-4 text-lg font-semibold text-slate-900 sm:px-6">{{ __('store.builder_result', ['count' => $input['cameras']]) }}</h2>

                    @if ($recommendation['lines'] !== [])
                        <ul class="divide-y divide-slate-100">
                            @foreach ($recommendation['lines'] as $line)
                                <li class="flex items-start justify-between gap-4 px-5 py-4 sm:px-6">
                                    <div class="min-w-0">
                                        <p class="text-xs font-medium text-brand-700">{{ __('store.builder_role_'.$line['role']) }}</p>
                                        <a href="{{ route('products.show', $line['product']) }}" class="mt-0.5 block text-sm font-semibold break-words text-slate-900 hover:text-brand-700">{{ $line['product']->trans('name') }}</a>
                                        <p class="mt-0.5 text-xs text-slate-500 tabular-nums">{{ $line['quantity'] }} × {{ money($line['product']->displayPrice()) }}</p>
                                    </div>
                                    <span class="shrink-0 text-sm font-semibold text-slate-900 tabular-nums">{{ money($line['total']) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if ($recommendation['missing'] !== [])
                        <ul class="grid gap-1.5 border-t border-slate-100 bg-amber-50/60 px-5 py-4 text-sm text-amber-900 sm:px-6">
                            @foreach ($recommendation['missing'] as $role)
                                <li>{{ __('store.builder_missing_'.$role) }}</li>
                            @endforeach
                        </ul>
                    @endif

                    <div class="grid gap-4 border-t border-slate-200 px-5 py-5 sm:px-6">
                        @if ($recommendation['lines'] !== [])
                            <div class="flex items-baseline justify-between gap-4">
                                <span class="text-sm font-medium text-slate-600">{{ __('store.builder_total') }}</span>
                                <span class="text-2xl font-semibold text-brand-800 tabular-nums">{{ money($recommendation['total']) }}</span>
                            </div>
                            <p class="text-xs text-slate-500">@unless (in_array('drive_small', $recommendation['missing'], true)){{ __('store.builder_storage_note') }} @endunless{{ __('store.free_shipping') }}</p>
                            <form method="POST" action="{{ route('system-builder.cart') }}">
                                @csrf
                                <input type="hidden" name="cameras" value="{{ $input['cameras'] }}">
                                <input type="hidden" name="type" value="{{ $recommendation['type'] }}">
                                <input type="hidden" name="camera" value="{{ $input['camera'] ?? '' }}">
                                <button type="submit" class="ui-button-primary min-h-12 w-full">{{ __('store.builder_add_all') }}</button>
                            </form>
                        @endif
                        <a href="{{ route('quote.create') }}" class="text-center text-sm font-semibold text-brand-700 hover:text-brand-800">{{ __('store.builder_ask_quote') }}</a>
                    </div>
                </section>
            @endif

            @if ($packages->isNotEmpty())
                <section @class(['mt-8' => $recommendation])>
                    <h2 class="text-lg font-semibold text-slate-900">{{ __('store.builder_prefer_package') }}</h2>
                    <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2">
                        @foreach ($packages as $package)
                            <x-store.package-card :package="$package" />
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    </div>
</x-store.layout>
