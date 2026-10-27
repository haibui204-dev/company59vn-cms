@props([
    'src',
    'alt' => '',
    'widths' => null,
    'sizes' => '100vw',
    'loading' => 'lazy',
    'decoding' => 'async',
    'fetchpriority' => null,
    'fallback' => null,
])

@php
    $picture = image_picture((string) $src, $widths);
    $defaults = [
        'src' => $picture['fallback'],
        'alt' => $alt,
        'loading' => $loading,
        'decoding' => $decoding,
    ];
    if ($picture['width'] === null && $fallback && ! preg_match('#^https?://#i', (string) $src)) {
        $defaults['src'] = asset($fallback);
    }
    if ($picture['width'] !== null) {
        $defaults['width'] = $picture['width'];
    }
    if ($picture['height'] !== null) {
        $defaults['height'] = $picture['height'];
    }
    $imageAttributes = $attributes->merge($defaults);
@endphp

@if($picture['sources'] !== [])
    <picture class="media-picture">
        @foreach($picture['sources'] as $source)
            <source type="{{ $source['type'] }}" srcset="{{ $source['srcset'] }}" sizes="{{ $sizes }}">
        @endforeach
        <img {{ $imageAttributes }}@if($fetchpriority) fetchpriority="{{ $fetchpriority }}"@endif>
    </picture>
@else
    <img {{ $imageAttributes }}@if($fetchpriority) fetchpriority="{{ $fetchpriority }}"@endif>
@endif
