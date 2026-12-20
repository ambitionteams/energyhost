{{-- <head> contents shared by the site, client and admin layouts: SEO meta, Organization JSON-LD, pricing boot, theme assets. --}}
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('layouts.partials.seo')
    {{-- Preload the two fonts every page paints first (hashed build files, cached for a year). --}}
    @foreach (['node_modules/@fontsource/hanken-grotesk/files/hanken-grotesk-latin-400-normal.woff2', 'node_modules/@fontsource/familjen-grotesk/files/familjen-grotesk-latin-700-normal.woff2'] as $font)
        @php try { $fontUrl = \Illuminate\Support\Facades\Vite::asset($font); } catch (\Throwable) { $fontUrl = null; } @endphp
        @if ($fontUrl)<link rel="preload" href="{{ $fontUrl }}" as="font" type="font/woff2" crossorigin>@endif
    @endforeach
    <x-pricing-boot />
    @vite(app(\App\Services\Brand\ThemeManager::class)->assets())
    @foreach (app(\App\Services\Brand\ThemeManager::class)->stylesheets() as $themeCss)
        <link rel="stylesheet" href="{{ $themeCss }}">
    @endforeach
    @stack('head')
