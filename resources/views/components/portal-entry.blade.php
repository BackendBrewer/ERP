@props(['title', 'centered' => false, 'photoFree' => false])
@php
    $brand = config('app.name') === 'Laravel' ? 'MSZ ERP' : config('app.name', 'MSZ ERP');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} &middot; {{ $brand }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body @class(['erp-dashboard erp-module-page portal-entry', 'portal-entry-photo-free' => $photoFree])>
    <x-dashboard.symbols />
    <a class="dashboard-skip" href="#portal-entry-content">Skip to content</a>
    <div class="portal-entry-frame portal-content">
        <header class="portal-entry-header dashboard-glass">
            <a href="{{ url('/') }}" class="portal-entry-brand" aria-label="{{ $brand }} home">
                <span class="dashboard-brand"><x-dashboard.icon name="graduation" /></span>
                <span>{{ $brand }}</span>
            </a>
            {{ $navigation ?? '' }}
            {{ $action ?? '' }}
        </header>

        <main id="portal-entry-content" @class(['portal-entry-main', 'portal-entry-centered' => $centered]) tabindex="-1">
            {{ $slot }}
        </main>

        {{ $footer ?? '' }}
    </div>
</body>
</html>
