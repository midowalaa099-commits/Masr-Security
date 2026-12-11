<x-store.layout>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <div>
            <h1 class="text-3xl font-semibold text-slate-900 sm:text-4xl">{{ __('store.checkout') }}</h1>
            <p class="mt-2 max-w-[60ch] text-sm text-slate-600">{{ __('store.guest_note') }}</p>
        </div>

        <form method="POST" action="{{ route('checkout.store') }}" x-data="{ method: '{{ old('payment_method', 'cash_on_delivery') }}' }" class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-[1fr_400px]">
            @csrf

            <div class="space-y-6">
                <!-- Contact -->
                <section class="ui-panel p-6">
                    <h2 class="flex items-center gap-3 text-lg font-semibold text-slate-900">
                        <span class="flex h-7 w-7 items-center justify-center rounded-md border border-slate-300 text-sm font-medium text-slate-600 tabular-nums">1</span>
                        {{ __('store.contact') }}
                    </h2>

                    <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <x-input-label for="customer_name" :value="__('store.customer_name')" />
                            <x-text-input id="customer_name" name="customer_name" class="mt-1 block w-full" :value="old('customer_name', $preset['name'])"
                                placeholder="{{ __('store.customer_name') }}" required autocomplete="name" />
                            <x-input-error :messages="$errors->get('customer_name')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="phone" :value="__('store.phone')" />
                            <x-text-input id="phone" name="phone" class="mt-1 block w-full" :value="old('phone', $preset['phone'])"
                                placeholder="01XXXXXXXXX" dir="ltr" required autocomplete="tel" />
                            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                        </div>
                        <div class="sm:col-span-2">
                            <x-input-label for="email" :value="__('store.email')" />
                            <x-text-input id="email" type="email" name="email" class="mt-1 block w-full" :value="old('email', $preset['email'])"
                                dir="ltr" autocomplete="email" />
                            <x-input-error :messages="$errors->get('email')" class="mt-2" />
                        </div>
                    </div>
                </section>

                <!-- Delivery -->
                <section class="ui-panel p-6">
                    <h2 class="flex items-center gap-3 text-lg font-semibold text-slate-900">
                        <span class="flex h-7 w-7 items-center justify-center rounded-md border border-slate-300 text-sm font-medium text-slate-600 tabular-nums">2</span>
                        {{ __('store.delivery_to') }}
                    </h2>

                    <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <x-input-label for="governorate" :value="__('store.governorate')" />
                            <x-text-input id="governorate" name="governorate" class="mt-1 block w-full" :value="old('governorate')"
                                placeholder="{{ __('store.governorate') }}" />
                            <x-input-error :messages="$errors->get('governorate')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="city" :value="__('store.city')" />
                            <x-text-input id="city" name="city" class="mt-1 block w-full" :value="old('city')" placeholder="{{ __('store.city') }}" />
                            <x-input-error :messages="$errors->get('city')" class="mt-2" />
                        </div>
                        <div class="sm:col-span-2">
                            <x-input-label for="address_line" :value="__('store.address_line')" />
                            <x-text-input id="address_line" name="address_line" class="mt-1 block w-full" :value="old('address_line')"
                                placeholder="{{ __('store.address_line') }}" />
                            <x-input-error :messages="$errors->get('address_line')" class="mt-2" />
                        </div>
                        <div class="sm:col-span-2">
                            <x-input-label for="notes" :value="__('store.notes')" />
                            <textarea id="notes" name="notes" rows="2"
                                class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500"
                                placeholder="{{ __('store.notes') }}">{{ old('notes') }}</textarea>
                            <x-input-error :messages="$errors->get('notes')" class="mt-2" />
                        </div>
                    </div>
                </section>

                <!-- Payment -->
                <section class="ui-panel p-6">
                    <h2 class="flex items-center gap-3 text-lg font-semibold text-slate-900">
                        <span class="flex h-7 w-7 items-center justify-center rounded-md border border-slate-300 text-sm font-medium text-slate-600 tabular-nums">3</span>
                        {{ __('store.payment_method') }}
                    </h2>

                    <div class="mt-5 space-y-3">
                        @php
                            $options = [
                                'cash_on_delivery' => ['label' => __('payments.method_cash_on_delivery'), 'icon' => 'cash', 'hint' => __('payments.cash_on_delivery_hint')],
                                'card' => ['label' => __('payments.method_card'), 'icon' => 'card', 'hint' => 'Visa · Mastercard'],
                                'wallet' => ['label' => __('payments.method_wallet'), 'icon' => 'wallet', 'hint' => 'Vodafone Cash'],
                            ];
                        @endphp

                        @foreach ($paymentMethods as $paymentMethod)
                            @php $option = $options[$paymentMethod->value] ?? null; @endphp
                            @continue(! $option)

                            <label class="flex cursor-pointer items-center gap-4 rounded-lg border-2 p-4 transition-colors {{ $paymentMethod->value === old('payment_method', 'cash_on_delivery') ? 'border-brand-600 bg-brand-50/50' : 'border-slate-200 hover:border-slate-300' }}"
                                :class="method === '{{ $paymentMethod->value }}' ? 'border-brand-600 bg-brand-50/50' : 'border-slate-200'">
                                <input type="radio" name="payment_method" value="{{ $paymentMethod->value }}" x-model="method"
                                    class="h-4 w-4 border-slate-300 text-brand-600 focus:ring-brand-500">
                                <span class="flex h-10 w-10 items-center justify-center rounded-md bg-slate-100 text-brand-700" aria-hidden="true">
                                    @if ($option['icon'] === 'cash')
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75A2.25 2.25 0 014.5 4.5h15a2.25 2.25 0 012.25 2.25v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75z"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 8.25h.008v.008H6V8.25zm12 7.5h.008v.008H18v-.008zM15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    @elseif ($option['icon'] === 'wallet')
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a2.25 2.25 0 00-2.25-2.25H15a3 3 0 11-6 0H5.25A2.25 2.25 0 003 12m18 0v6a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 18v-6m18 0V9M3 12V9m18 0a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 9m18 0V6a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 6v3" /></svg>
                                    @else
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                    @endif
                                </span>
                                <span class="flex-1">
                                    <span class="block text-sm font-semibold text-slate-900">{{ $option['label'] }}</span>
                                    <span class="block text-xs text-slate-500">{{ $option['hint'] }}</span>
                                </span>
                            </label>
                        @endforeach

                        @if ($paymentMethods->count() === 1)
                            <p class="rounded-md bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-900 ring-1 ring-inset ring-amber-200">
                                {{ __('payments.online_payment_setup_required') }}
                            </p>
                        @endif
                        <x-input-error :messages="$errors->get('payment_method')" class="mt-2" />
                    </div>
                </section>
            </div>

            <!-- Summary -->
            <aside class="ui-panel h-fit p-6 lg:sticky lg:top-28">
                <h2 class="text-lg font-semibold text-slate-900">{{ __('store.order_summary') }} <span class="text-sm font-normal text-slate-500 tabular-nums">({{ $items->sum('quantity') }})</span></h2>

                <ul class="mt-4 max-h-72 space-y-3 overflow-y-auto pe-1">
                    @foreach ($items as $item)
                        <li class="flex items-start gap-3">
                            <span class="block h-12 w-12 shrink-0 overflow-hidden rounded-md border border-slate-200 bg-white p-1">
                                @if ($item->imageUrl)
                                    <x-store.image :src="$item->imageUrl" :alt="$item->name" width="96" height="96" sizes="48px" class="h-full w-full object-contain" />
                                @endif
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="line-clamp-2 text-xs font-medium text-slate-800">{{ $item->name }}</p>
                                <p class="mt-0.5 flex items-baseline justify-between gap-2 tabular-nums">
                                    <span class="text-xs text-slate-500">{{ $item->quantity }} × {{ money($item->unitPrice) }}</span>
                                    <span class="whitespace-nowrap text-sm font-medium text-slate-900">{{ money($item->lineTotal()) }}</span>
                                </p>
                            </div>
                        </li>
                    @endforeach
                </ul>

                <dl class="mt-5 space-y-3 border-t border-slate-100 pt-5 text-sm">
                    <div class="flex items-center justify-between">
                        <dt class="text-slate-500">{{ __('store.subtotal') }}</dt>
                        <dd class="font-medium text-slate-900 tabular-nums">{{ money($subtotal) }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-slate-500">{{ __('store.shipping') }}</dt>
                        <dd class="{{ $shippingFee > 0 ? 'text-slate-900' : 'text-emerald-700' }} font-medium tabular-nums">
                            {{ $shippingFee > 0 ? money($shippingFee) : __('store.free') }}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between border-t border-slate-100 pt-3">
                        <dt class="text-base font-semibold text-slate-900">{{ __('store.total') }}</dt>
                        <dd class="text-xl font-semibold text-brand-800 tabular-nums">{{ money($total) }}</dd>
                    </div>
                </dl>

                <button type="submit" class="mt-6 flex min-h-12 w-full items-center justify-center rounded-lg bg-brand-700 px-6 text-sm font-semibold text-white transition-colors hover:bg-brand-800">
                    {{ __('store.place_order') }}
                </button>

                <p class="mt-3 flex items-start justify-center gap-1.5 text-center text-xs text-slate-500">
                    <svg class="mt-0.5 h-3.5 w-3.5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" /></svg>
                    {{ __('store.secure_checkout') }}
                </p>
            </aside>
        </form>
    </div>

</x-store.layout>
