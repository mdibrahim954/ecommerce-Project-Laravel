@php
    $page = max(1, (int) request()->query('page', 1));
    $storeName = setting('store_name');
    $pageTitle = trim($__env->yieldContent('meta_title')) ?: trim($__env->yieldContent('title'));
    $pageTitle = $pageTitle === ''
        ? (setting('meta_title') ?: $storeName.' – '.setting('tagline'))
        : html_entity_decode($pageTitle, ENT_QUOTES).($page > 1 ? " – Page {$page}" : '').' – '.$storeName;
    $description = Str::limit(html_entity_decode(trim($__env->yieldContent('description')), ENT_QUOTES) ?: (setting('meta_description') ?: (string) setting('tagline')), 165);
    $canonical = trim($__env->yieldContent('canonical')) ?: url()->current().($page > 1 ? '?page='.$page : '');
    $image = html_entity_decode(trim($__env->yieldContent('og_image')), ENT_QUOTES) ?: asset('images/icon-512.png');
    $robots = trim($__env->yieldContent('robots')) ?: 'index, follow, max-image-preview:large, max-snippet:-1';
@endphp
<title>{{ $pageTitle }}</title>
<meta name="description" content="{{ $description }}">
<meta name="robots" content="{{ $robots }}">
<link rel="canonical" href="{{ $canonical }}">
<meta property="og:site_name" content="{{ $storeName }}">
<meta property="og:type" content="{{ trim($__env->yieldContent('og_type')) ?: 'website' }}">
<meta property="og:title" content="{{ $pageTitle }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:image" content="{{ $image }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $pageTitle }}">
<meta name="twitter:description" content="{{ $description }}">
<meta name="twitter:image" content="{{ $image }}">
@if (setting('google_verification'))<meta name="google-site-verification" content="{{ setting('google_verification') }}">@endif
@if (setting('bing_verification'))<meta name="msvalidate.01" content="{{ setting('bing_verification') }}">@endif
