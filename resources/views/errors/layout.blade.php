{{--
    Error pages (404, 419, 500, 503) in the EnergyHost design. Standalone on purpose: no session, database, Vite build
    or theme is needed, so an error never cascades into a second one. Child views set: code, title, message, and
    optionally section('actions') and section('extra').
--}}
@php
    $home = \Illuminate\Support\Facades\Route::has('home') ? route('home') : url('/');
    $links = collect([
        ['hosting.shared', 'Shared Hosting'],
        ['hosting.cloud', 'Cloud Hosting'],
        ['hosting.agent', 'AI Agents'],
        ['domains.index', 'Domains'],
        ['contact', 'Contact us'],
    ])->filter(fn ($l) => \Illuminate\Support\Facades\Route::has($l[0]));
    $brand = config('ambition.brand');
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#0F1A16">
    <title>@yield('title') | {{ $brand }}</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 34 34'%3E%3Ccircle cx='17' cy='17' r='17' fill='%23D5F26B'/%3E%3Cpath d='M19 6 9 19h7l-2 9 10-13h-7l2-9z' fill='%230F1A16'/%3E%3C/svg%3E">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
</head>
<body>
<header class="site-header">
  <div class="wrap">
    <a class="logo" href="{{ $home }}" aria-label="{{ $brand }} home"><x-eh.logo /><span>{{ $brand }}</span></a>
    <div class="header-actions"><a class="btn btn-dark" style="min-height:44px;padding:10px 20px" href="{{ $home }}">Home</a></div>
  </div>
</header>
<main id="main">
<section class="section-tight"><div class="wrap" style="max-width:820px">
  <div class="panel" style="margin-top:24px">
    <p class="eyebrow">Error @yield('code')</p>
    <h1 class="auth-h">@yield('title')</h1>
    <p class="lead">@yield('message')</p>
    <div class="hero-ctas" style="margin-top:24px">
      @hasSection('actions')
        @yield('actions')
      @else
        <a class="btn btn-lime" href="{{ $home }}">Back to the homepage</a>
      @endif
    </div>
    @yield('extra')
    @if ($links->isNotEmpty())
      <div style="border-top:1px solid var(--line);margin-top:32px;padding-top:20px">
        <p style="font-weight:600">Popular pages</p>
        <div class="acct-nav" style="margin-top:12px">@foreach ($links as [$route, $label])<a href="{{ route($route) }}">{{ $label }}</a>@endforeach</div>
      </div>
    @endif
  </div>
  <p class="muted center" style="margin:20px 0 40px;font-size:14px">Need a hand? Email <a href="mailto:{{ config('ambition.contact.support_email') }}">{{ config('ambition.contact.support_email') }}</a>@if (\Illuminate\Support\Facades\Route::has('status')) or <a href="{{ route('status') }}">check service status</a>@endif.</p>
</div></section>
</main>
</body>
</html>
