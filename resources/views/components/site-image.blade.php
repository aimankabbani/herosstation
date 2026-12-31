@props(['path' => null, 'alt' => '', 'widths' => [400, 800], 'sizes' => '100vw', 'eager' => false])
{{-- An uploaded picture in the size the screen needs. Without a picture, the site's own background is shown. --}}
@php
$srcset = $path ? \App\Support\SiteImage::srcset($path, $widths) : null;
@endphp
<img src="{{ $path ? \App\Support\SiteImage::url($path, $widths[count($widths) - 1]) : \App\Support\Asset::url('assets/images/hero-bg-900.webp') }}"
    @if ($srcset) srcset="{{ $srcset }}" sizes="{{ $sizes }}" @endif
    alt="{{ $alt }}" decoding="async"
    @if ($eager) fetchpriority="high" @else loading="lazy" @endif
    {{ $attributes }}>
