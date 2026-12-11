<button {{ $attributes->merge(['type' => 'submit', 'class' => 'ui-button-primary min-h-11 border border-transparent text-sm disabled:cursor-not-allowed disabled:opacity-50']) }}>
    {{ $slot }}
</button>
