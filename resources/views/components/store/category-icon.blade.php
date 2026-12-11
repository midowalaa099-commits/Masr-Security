@props(['slug'])

@php
    $shape = match (strtolower(str_replace(' ', '-', $slug))) {
        'cctv-cameras', 'bullet-cameras' => 'm3 7 11-3 5 7-11 3-5-7Zm5 7-1 5H3m11-8 4-1m0-4 3-1v8l-2-2',
        'dome-cameras', 'ptz-cameras' => 'M3 10h18M5 10V7h14v3M4 10a8 8 0 0 0 16 0m-5 3a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z',
        'wireless-cameras' => 'M9 8h6a3 3 0 0 1 3 3v5a3 3 0 0 1-3 3H9a3 3 0 0 1-3-3v-5a3 3 0 0 1 3-3Zm5 5a2 2 0 1 1-4 0 2 2 0 0 1 4 0ZM9 22h6m-3-3v3M8 5a6 6 0 0 1 8 0M5 2a10 10 0 0 1 14 0',
        'nvr', 'nvr-dvr', 'nvr-recorders' => 'M4 8h16a2 2 0 0 1 2 2v6a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-6a2 2 0 0 1 2-2ZM5 12h7m-7 3h4M17 5V2m-3 3a4 4 0 0 1 6 0m-1 8h.01',
        'dvr', 'dvr-recorders' => 'M4 6h16a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2ZM5 10h9m-9 4h4m-4 2h4m11-3a2 2 0 1 1-4 0 2 2 0 0 1 4 0Z',
        'access-control' => 'M8 2h8a3 3 0 0 1 3 3v14a3 3 0 0 1-3 3H8a3 3 0 0 1-3-3V5a3 3 0 0 1 3-3ZM9 6h6m-6 5h.01M12 11h.01M15 11h.01M9 14h.01M12 14h.01M15 14h.01M10 18h4',
        'interactive-displays' => 'M4 3h16a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2ZM8 21h8m-4-4v4M7 12l4-4 3 3 3-5',
        'networking' => 'M4 12h16a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2Zm1 0V5m14 7V5M6 16h.01M9 16h.01M12 16h.01M9 6a5 5 0 0 1 6 0M6 3a10 10 0 0 1 12 0',
        'storage', 'storage-accessories' => 'M7 2h10a2 2 0 0 1 2 2v16a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2Zm9 8a4 4 0 1 1-8 0 4 4 0 0 1 8 0Zm-4 0 4 5M8 19h.01M12 19h4',
        'audio-system', 'audio-systems' => 'M8 2h8a2 2 0 0 1 2 2v16a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2Zm6 5a2 2 0 1 1-4 0 2 2 0 0 1 4 0Zm2 9a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z',
        'power-supplies', 'power-supplies-ups' => 'M5 4h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Zm8 3-5 6h4l-1 4 5-6h-4l1-4ZM7 2v2m10-2v2',
        'racks', 'racks-cabinets' => 'M7 2h10a2 2 0 0 1 2 2v16a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2ZM5 8h14M5 14h14M8 5h.01M8 11h.01M8 17h.01M12 5h4m-4 6h4m-4 6h4',
        'cables-connectors' => 'M7 2v4m4-4v4M5 6h8v3a4 4 0 0 1-8 0V6Zm4 7v4a4 4 0 0 0 8 0v-3m-2-4h4v4h-4v-4Zm2-3v3',
        'mounts', 'mounts-brackets' => 'M3 3h5v18H3V3Zm5 9h8V5h5v12h-5v-5M5.5 7h.01m0 10h.01M18.5 8h.01m0 6h.01',
        'computer-equipment' => 'M3 4h12a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1ZM6 19h6m-3-4v4M19 4h3v15h-3V4ZM20.5 7h.01',
        default => 'm12 3 9 5v9l-9 5-9-5V8l9-5Zm-9 5 9 5 9-5m-9 5v9M7.5 5.5l9 5',
    };
@endphp

<svg {{ $attributes->class(['h-6 w-6'])->merge(['fill' => 'none', 'stroke' => 'currentColor', 'stroke-width' => '1.6', 'viewBox' => '0 0 24 24', 'aria-hidden' => 'true', 'focusable' => 'false']) }}>
    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $shape }}" />
</svg>
