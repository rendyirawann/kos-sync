{{--
    SEO head bersama untuk semua layout.

    Override per halaman:
      @section('title', 'Judul Halaman')          → "Judul Halaman | Kos Sync"
      @section('meta_description', '...')
      @section('og_image', 'https://...')
      @section('og_type', 'article')
    Parameter include:
      noindex (bool) → paksa noindex, nofollow (auth, admin, error)
--}}
@php
    // @section('x', 'teks') sudah di-escape Blade; decode dulu agar tidak ter-escape dua kali.
    $pageTitle = html_entity_decode(trim($__env->yieldContent('title')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $fullTitle = $pageTitle !== ''
        ? Str::limit($pageTitle, 55 - mb_strlen($brand['name']), '…') . ' | ' . $brand['name']
        : $brand['name'] . ' — ' . $brand['tagline'];
    $metaDescription = Str::limit(html_entity_decode(trim($__env->yieldContent('meta_description')), ENT_QUOTES | ENT_HTML5, 'UTF-8') ?: $brand['description'], 155, '…');
    $ogImage = trim($__env->yieldContent('og_image')) ?: $brand['og_image_url'];
    $ogType = trim($__env->yieldContent('og_type')) ?: 'website';
    // Canonical tanpa query string (utm_*, fbclid, dsb.).
    $canonical = url()->current();
    $robots = ($noindex ?? false) || ! app()->isProduction() ? 'noindex, nofollow' : $brand['robots'];
@endphp

<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
<meta name="theme-color" content="{{ $brand['theme_color'] }}" />

<title>{{ $fullTitle }}</title>

<meta name="description" content="{{ $metaDescription }}" />
<meta name="keywords" content="{{ $brand['keywords'] }}" />
<meta name="author" content="{{ $brand['author'] }}" />
<meta name="application-name" content="{{ $brand['name'] }}" />
<meta name="apple-mobile-web-app-title" content="{{ $brand['short_name'] }}" />
<meta name="robots" content="{{ $robots }}" />
<link rel="canonical" href="{{ $canonical }}" />

@if ($brand['google_verification'])
    <meta name="google-site-verification" content="{{ $brand['google_verification'] }}" />
@endif

{{-- Open Graph --}}
<meta property="og:type" content="{{ $ogType }}" />
<meta property="og:locale" content="id_ID" />
<meta property="og:site_name" content="{{ $brand['name'] }}" />
<meta property="og:title" content="{{ $fullTitle }}" />
<meta property="og:description" content="{{ $metaDescription }}" />
<meta property="og:url" content="{{ $canonical }}" />
<meta property="og:image" content="{{ $ogImage }}" />
<meta property="og:image:width" content="1200" />
<meta property="og:image:height" content="630" />
<meta property="og:image:alt" content="{{ $brand['name'] }}" />

{{-- Twitter / X --}}
<meta name="twitter:card" content="summary_large_image" />
<meta name="twitter:title" content="{{ $fullTitle }}" />
<meta name="twitter:description" content="{{ $metaDescription }}" />
<meta name="twitter:image" content="{{ $ogImage }}" />
@if ($brand['twitter'])
    <meta name="twitter:site" content="{{ Str::start($brand['twitter'], '@') }}" />
@endif

{{-- Favicon set --}}
<link rel="icon" href="{{ $brand['favicon_url'] }}" sizes="48x48" />
<link rel="icon" href="{{ $brand['favicon_svg_url'] }}" type="image/svg+xml" />
<link rel="icon" type="image/png" sizes="32x32" href="{{ $brand['favicon_png_url'] }}" />
<link rel="apple-touch-icon" sizes="180x180" href="{{ $brand['apple_icon_url'] }}" />
<link rel="manifest" href="{{ $brand['manifest_url'] }}" />

<meta name="csrf-token" content="{{ csrf_token() }}" />
