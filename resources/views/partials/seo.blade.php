{{-- Title, description, language versions and sharing preview. Pages fill the sections used here:
     title, meta_description, meta_image, canonical_path (without the language) and noindex. --}}
@php
    $locale = app()->getLocale();
    $path = trim($__env->yieldContent('canonical_path', implode('/', array_slice(request()->segments(), 1))), '/');
    $address = fn ($lang) => \App\Support\Seo::url($lang . ($path === '' ? '' : '/' . $path));
    $image = $__env->yieldContent('meta_image', e(asset('assets/images/share.jpg')));
@endphp
<title>@yield('title', 'Heroes Station')</title>
<link rel="icon" href="{{ \App\Support\Asset::url('assets/images/favicon.ico') }}" sizes="48x48">
<link rel="apple-touch-icon" href="{{ \App\Support\Asset::url('assets/images/apple-touch-icon.png') }}">
<meta name="theme-color" content="#0b0b0b">
@hasSection('noindex')
<meta name="robots" content="noindex">
@else
{{-- Proves to Google Search Console that this site is ours. Removing it ends the access. --}}
<meta name="google-site-verification" content="22u-HO5WhHZqjSkpO2c_5PjNk1osy8LB2a1NyGxB_Ck">
<meta name="description" content="@yield('meta_description', __('translate.seo_default_description'))">
<link rel="canonical" href="{{ $address($locale) }}">
<link rel="alternate" hreflang="ar" href="{{ $address('ar') }}">
<link rel="alternate" hreflang="en" href="{{ $address('en') }}">
<link rel="alternate" hreflang="x-default" href="{{ $address('ar') }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Heroes Station">
<meta property="og:title" content="@yield('title', 'Heroes Station')">
<meta property="og:description" content="@yield('meta_description', __('translate.seo_default_description'))">
<meta property="og:url" content="{{ $address($locale) }}">
<meta property="og:image" content="{!! $image !!}">
<meta property="og:locale" content="{{ $locale === 'ar' ? 'ar_SY' : 'en_US' }}">
<meta property="og:locale:alternate" content="{{ $locale === 'ar' ? 'en_US' : 'ar_SY' }}">
<meta name="twitter:card" content="summary_large_image">
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'EntertainmentBusiness',
    '@id' => \App\Support\Seo::url('/') . '#business',
    'name' => 'Heroes Station',
    'url' => \App\Support\Seo::url('/'),
    'logo' => asset('assets/images/logo.png'),
    'image' => asset('assets/images/share.jpg'),
    'telephone' => '+963987040707',
    'email' => 'info@heroesstation.org',
    'address' => [
        '@type' => 'PostalAddress',
        'streetAddress' => 'داماسكينو مول، B3',
        'addressLocality' => 'دمشق',
        'addressCountry' => 'SY',
    ],
    'sameAs' => [
        'https://www.facebook.com/HeroesStation1',
        'https://www.instagram.com/heroesstation1/',
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endif
