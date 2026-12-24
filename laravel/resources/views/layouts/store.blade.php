<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
@php($site = setting('site_name', 'The Secret Moments'))
<title>{{ $title ?? $site }}</title>
<meta name="description" content="{{ $description ?? setting('seo_meta_description') }}">
<meta name="theme-color" content="#000000">
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="canonical" href="{{ $canonical ?? url()->current() }}">
@if(!empty($noindex))<meta name="robots" content="noindex,follow">@endif
<meta property="og:title" content="{{ $title ?? $site }}">
<meta property="og:description" content="{{ $description ?? setting('seo_meta_description') }}">
<meta property="og:type" content="{{ $ogType ?? 'website' }}">
<meta property="og:url" content="{{ $canonical ?? url()->current() }}">
@isset($ogImage)<meta property="og:image" content="{{ $ogImage }}">@endisset
<link rel="icon" href="{{ asset('assets/img/logo.svg') }}" type="image/svg+xml">
<link rel="preload" href="{{ asset('assets/fonts/jost.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="{{ asset('assets/fonts/marcellus.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ asset('assets/css/store.css') }}?v={{ filemtime(public_path('assets/css/store.css')) }}">
<script>document.documentElement.className='js';window.TSM={base:@json(url('/')),api:@json(url('/api/v1')),csrf:@json(csrf_token())};</script>
<script defer src="{{ asset('assets/js/store.js') }}?v={{ filemtime(public_path('assets/js/store.js')) }}"></script>
@stack('head')
</head>
<body>
<a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 bg-white p-2 z-50">Skip to content</a>
@include('store.partials.header')
<main id="main">
@yield('content')
</main>
@include('store.partials.footer')
@stack('scripts')
@if(!empty($editorPreview))@include('store.partials.editor-bridge')@endif
</body>
</html>
