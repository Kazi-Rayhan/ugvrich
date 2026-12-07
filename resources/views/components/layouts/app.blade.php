@props([
    'title' => null,
    'description' => null,
    'workspace' => false,
])

@php
    $researchWing = request()->routeIs('research', 'research.*', 'en.research', 'en.research.*', 'researcher.register', 'en.researcher.register', 'researcher.register.account', 'en.researcher.register.account');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-pt-28">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ffffff">

    <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png" sizes="64x64">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

    <title>{{ $title ? $title.' — '.$site->name() : $site->name().' · '.$site->tagline() }}</title>
    <meta name="description" content="{{ $description ?? $site->get('site_motto') }}">

    <meta property="og:title" content="{{ $title ?? $site->name() }}">
    <meta property="og:description" content="{{ $description ?? $site->get('site_motto') }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">

    {{-- Each script keeps its own face: Plus Jakarta Sans and Inter draw the Latin,
         Noto Sans Bengali the Bangla. Both are loaded whichever language the
         page is in — the English pages still print বাংলা in the language
         switch, and the Bangla pages are full of Latin names and acronyms. --}}
    {{ Vite::fonts(['plus-jakarta-sans', 'inter', 'noto-sans-bengali']) }}

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if ($researchWing)
        <link rel="stylesheet" href="{{ asset('css/research-wing.css').'?v='.filemtime(public_path('css/research-wing.css')) }}">
    @endif
    @if (request()->routeIs('research.collaborate', 'en.research.collaborate'))
        <link rel="stylesheet" href="{{ asset('css/research-collaborate.css').'?v='.filemtime(public_path('css/research-collaborate.css')) }}">
    @endif
</head>

<body class="frontend-actions min-h-screen">
    <a href="#main"
       class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded-full
              focus:bg-brand-600 focus:px-5 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-white">
        {{ __('site.cards.skip_to_content') }}
    </a>

    @unless ($workspace)
        @if ($researchWing)
            <x-research-wing-header />
        @else
            <x-site-header />
        @endif
    @endunless

    <main id="main">
        {{ $slot }}
    </main>

    @unless ($workspace)
        @if ($researchWing)
            <x-research-wing-footer />
        @else
            <x-site-footer />
            <x-floating-actions />
        @endif
    @endunless
</body>
</html>
