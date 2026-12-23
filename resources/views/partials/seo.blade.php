{{--
    Meta SEO & social share bersama untuk halaman publik.
    Parameter: $title, $description, $path (mis. '/gallery'), opsional $image (URL absolut).
    URL dikunci ke domain produksi supaya canonical tidak ikut APP_URL yang salah.
--}}
@php
    $seoBase = 'https://dotsawangan.com';
    $seoUrl = $seoBase . ($path === '/' ? '/' : $path);
    $seoImage = $image ?? $seoBase . '/images/og-image.jpg';
@endphp
    <meta name="description" content="{{ $description }}">
    <meta name="robots" content="index, follow, max-image-preview:large">
    <link rel="canonical" href="{{ $seoUrl }}">
    @if (config('services.bing.site_verification'))
    <meta name="msvalidate.01" content="{{ config('services.bing.site_verification') }}">
    @endif

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="DOT Teens Sawangan">
    <meta property="og:locale" content="id_ID">
    <meta property="og:url" content="{{ $seoUrl }}">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:image" content="{{ $seoImage }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="DOT Teens GBI ERC Sawangan">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $title }}">
    <meta name="twitter:description" content="{{ $description }}">
    <meta name="twitter:image" content="{{ $seoImage }}">
