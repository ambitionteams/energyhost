{{--
    EnergyHost public layout (markup and classes of the original EnergyHost header/footer, design/original/includes).
    Pass to @extends: title, description, noindex, active (nav key), cta [title, href, label] for the band above the footer.
    RULE (zero broken links): every href is route('...'). Prices only through PricingService / Copy tokens.
--}}
@php
    use App\Support\Copy;
    $pricing = app(\App\Services\Pricing\PricingService::class);
    $cartCount = app(\App\Services\Cart\Cart::class)->count();
    $me = auth()->user();
    $isStaff = $me && auth()->user()->isStaff() && \Illuminate\Support\Facades\Route::has('admin.dashboard');
    $account = $me ? ($isStaff ? route('admin.dashboard') : route('dashboard')) : route('login');
    $accountLabel = $me ? ($isStaff ? 'Admin panel' : 'My account') : 'Log in';
    $brand = config('ambition.brand');
    $active = $active ?? null;
    $offer = (string) config('ambition.offer_bar.text');
    [$offerLead, $offerRest] = str_contains($offer, ':') && ! str_starts_with($offer, '{') ? array_map('trim', explode(':', $offer, 2)) : [null, $offer];
    $ctaDefault = config('ambition.cta.default');
    $cta = $cta ?? [];
    $ctaTitle = $cta['title'] ?? $cta[0] ?? $ctaDefault['title'];
    $ctaHref = $cta['href'] ?? $cta[1] ?? route($ctaDefault['route']).'#'.$ctaDefault['anchor'];
    $ctaLabel = $cta['label'] ?? $cta[2] ?? $ctaDefault['label'];
    $currencies = $pricing->currencies();
    $current = $pricing->currency();
@endphp
<!doctype html>
<html lang="en" data-currency="{{ $current }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('layouts.partials.seo')
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 34 34'%3E%3Ccircle cx='17' cy='17' r='17' fill='%23D5F26B'/%3E%3Cpath d='M19 6 9 19h7l-2 9 10-13h-7l2-9z' fill='%230F1A16'/%3E%3C/svg%3E">
    <meta name="theme-color" content="#0F1A16">
    <x-pricing-boot />
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}?v={{ @filemtime(public_path('assets/css/style.css')) }}">
    @vite(['resources/css/energyhost.css', 'resources/js/energyhost.js'])
    @foreach (app(\App\Services\Brand\ThemeManager::class)->stylesheets() as $themeCss)
        <link rel="stylesheet" href="{{ $themeCss }}">
    @endforeach
    @stack('head')
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
@if ($offer !== '')
<div class="announce">
  <span>@if ($offerLead)<b>{{ $offerLead }}:</b> @endif{{ Copy::html($offerRest) }}</span>
  <a href="{{ route('hosting.shared') }}#plans">{{ config('ambition.offer_bar.cta') }}</a>
</div>
@endif
<header class="site-header">
  <div class="wrap">
    <a class="logo" href="{{ route('home') }}" aria-label="{{ $brand }} home">
      @if (config('ambition.logo_url'))<img src="{{ config('ambition.logo_url') }}" alt="" width="34" height="34">@else<x-eh.logo />@endif
      <span>{{ $brand }}</span>
    </a>
    <nav class="nav" aria-label="Main">
      @foreach (config('energyhost.nav') as [$route, $label, $key])
        <a href="{{ route($route) }}" @if ($active === $key || request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
      @endforeach
    </nav>
    <div class="header-actions">
      @if (count($currencies) > 1)
      <details class="eh-cur" data-currency-menu>
        <summary aria-label="Currency: {{ $currencies[$current]['name'] ?? $current }}"><span data-currency-label>{{ $currencies[$current]['symbol'] ?? '' }} {{ $current }}</span><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></summary>
        <div class="eh-cur-menu" role="menu" aria-label="Show prices in">
          @foreach ($currencies as $code => $c)
            <a href="{{ route('currency.switch', $code) }}" role="menuitemradio" data-currency-option="{{ $code }}" aria-checked="{{ $code === $current ? 'true' : 'false' }}" data-symbol="{{ $c['symbol'] }}">{{ $c['symbol'] }} {{ $code }}<small>{{ $c['name'] }}</small></a>
          @endforeach
        </div>
      </details>
      @endif
      <a class="cart-link" href="{{ route('cart.index') }}" aria-label="Cart, {{ $cartCount }} items"><x-eh.icon name="cart" /><span class="cart-count">{{ $cartCount }}</span></a>
      <a class="btn btn-dark" style="min-height:44px;padding:10px 20px" href="{{ $account }}">{{ $accountLabel }}</a>
    </div>
  </div>
</header>
<main id="main">
  @if (session('status') || session('success') || session('error'))
    <div class="wrap" style="padding-top:16px"><x-eh.flash :errors="false" /></div>
  @endif
  @yield('content')
</main>
<footer class="site-footer">
  <div class="footer-cta">
    <div class="wrap band">
      <h2>{{ Copy::html($ctaTitle) }}</h2>
      <a class="btn btn-dark btn-arrow" href="{{ $ctaHref }}">{{ Copy::text($ctaLabel) }}<span class="dot"><x-eh.icon name="arrow" :size="16" /></span></a>
    </div>
  </div>
  <div class="wrap footer-main">
    <div class="footer-brand">
      <a class="footer-logo" href="{{ route('home') }}" aria-label="{{ $brand }} home">
        <x-eh.logo />
        <span>{{ $brand }}</span>
      </a>
      <p class="footer-pitch">{{ config('ambition.tagline') }}</p>
      <div class="footer-help">
        <a class="btn btn-lime" href="{{ route('contact') }}" data-open-chat><span class="ehc-dot"></span>Live chat, day and night</a>
        <a class="footer-mail" href="mailto:{{ config('ambition.contact.support_email') }}">{{ config('ambition.contact.support_email') }}</a>
      </div>
    </div>
    <div class="footer-cols">
      <nav aria-label="Hosting">
        <p class="h">Hosting</p>
        <a href="{{ route('hosting.shared') }}">Shared Hosting</a>
        <a href="{{ route('hosting.cloud') }}">Cloud Hosting</a>
        <a href="{{ route('hosting.vps') }}">VPS Hosting</a>
        <a href="{{ route('domains.index') }}">Domains</a>
        <a href="{{ route('domains.transfer') }}">Domain Transfer</a>
      </nav>
      <nav aria-label="AI agents">
        <p class="h">AI Agents</p>
        <a href="{{ route('hosting.agent') }}">All AI agents</a>
        <a href="{{ route('hosting.agent.n8n') }}">n8n VPS</a>
        <a href="{{ route('hosting.agent.hermes') }}">Hermes Agent VPS</a>
        <a href="{{ route('hosting.agent.openclaw') }}">OpenClaw VPS</a>
      </nav>
      <nav aria-label="Help">
        <p class="h">Help</p>
        <a href="{{ route('contact') }}" data-open-chat>Live chat</a>
        <a href="{{ $me ? route('dashboard.tickets.create') : route('contact') }}" data-open-tickets>Open a ticket</a>
        <a href="{{ $account }}">{{ $me ? $accountLabel : 'My account' }}</a>
        <a href="{{ route('contact') }}">Contact</a>
        <a href="{{ route('about') }}">About us</a>
        <a href="{{ route('status') }}">Service status</a>
      </nav>
      <nav aria-label="Legal">
        <p class="h">Legal</p>
        <a href="{{ route('legal.terms') }}">Terms of Service</a>
        <a href="{{ route('legal.privacy') }}">Privacy Policy</a>
        <a href="{{ route('legal.refund') }}">Refund Policy</a>
        <a href="{{ route('legal.aup') }}">Acceptable Use</a>
      </nav>
    </div>
  </div>
  <div class="wrap footer-pay" aria-label="Payment methods">
    <span class="lbl">Pay your way</span>
    @foreach (config('energyhost.footer.pay_chips') as $chip)<span class="pchip">{{ $chip }}</span>@endforeach
    <span class="lbl lbl-r">{{ config('energyhost.footer.pay_note') }}</span>
  </div>
  <div class="wrap footer-bottom">
    <span>© {{ date('Y') }} {{ $brand }} · {{ config('energyhost.footer.made_in') }}@if (config('ambition.legal_name')) · {{ config('ambition.legal_name') }}@endif @if (config('ambition.gstin')) · GSTIN {{ config('ambition.gstin') }}@endif</span>
    <span>{{ config('energyhost.footer.price_note') }}</span>
  </div>
</footer>
@include('partials.chat')
@stack('scripts')
</body>
</html>
