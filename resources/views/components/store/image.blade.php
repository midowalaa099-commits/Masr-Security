@props(['src', 'alt' => '', 'sizes' => '100vw', 'width' => 640, 'height' => null, 'loading' => 'lazy', 'priority' => false])
@php($image = app(\App\Services\MediaVariants::class)->attributes($src, (int) $width))
<img src="{{ $image['src'] }}" @if($image['srcset']) srcset="{{ $image['srcset'] }}" sizes="{{ $sizes }}" @endif
    width="{{ $image['srcset'] ? $image['width'] : $width }}" height="{{ $image['srcset'] ? $image['height'] : ($height ?? (int) round($width * 0.75)) }}"
    alt="{{ $alt }}" loading="{{ $priority ? 'eager' : $loading }}" decoding="async" @if($priority) fetchpriority="high" @endif {{ $attributes->except(['decoding', 'fetchpriority']) }}>
