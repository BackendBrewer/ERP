@props(['title', 'centered' => false, 'description' => null])
@php
    $brand = ! config('app.name') || config('app.name') === 'Laravel' ? 'MSZ ERP' : config('app.name');
@endphp

<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f7f6f0">
    @if($description)
        <meta name="description" content="{{ $description }}">
        <link rel="canonical" href="{{ url('/') }}">
        <meta property="og:title" content="{{ $title }} | {{ $brand }}">
        <meta property="og:description" content="{{ $description }}">
        <meta property="og:type" content="website">
    @else
        <meta name="robots" content="noindex, follow">
    @endif
    <link rel="icon" type="image/svg+xml" href="{{ asset('msz-mark.svg') }}">
    <title>{{ $title }} | {{ $brand }}</title>
    @vite('resources/css/erp-entry.css')
</head>
<body class="entry-page">
    <x-dashboard.symbols />
    <a class="entry-skip" href="#entry-content">Skip to content</a>

    <div class="entry-header">
        <header class="entry-shell entry-header-inner">
            <a href="{{ url('/') }}" class="entry-brand" aria-label="{{ $brand }} home">
                <span class="entry-brand-icon"><x-dashboard.icon name="graduation" /></span>
                <span>{{ $brand }}</span>
            </a>
            {{ $navigation ?? '' }}
            {{ $action ?? '' }}
        </header>
    </div>

    <main id="entry-content" @class(['entry-shell', 'entry-auth-main' => $centered]) tabindex="-1">
        {{ $slot }}
    </main>

    <footer class="entry-footer">
        {{ $footer ?? '' }}
        <div class="entry-shell entry-footer-inner">
            <a href="{{ url('/') }}" class="entry-footer-brand">{{ $brand }}</a>
            <p>Academy operations in one workspace.</p>
            @if(!$centered)<a href="{{ route(auth()->check() ? 'dashboard' : 'login') }}">{{ auth()->check() ? 'Open dashboard' : 'Portal login' }}</a>@endif
        </div>
    </footer>
</body>
</html>
