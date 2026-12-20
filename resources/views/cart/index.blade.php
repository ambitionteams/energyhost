{{-- Session cart (original EnergyHost cart layout). Every amount comes from Cart::summary() (PricingService);
     the promo code and billing period are re-validated on the server. Checkout needs an account. --}}
@extends('layouts.app', ['title' => 'Your cart', 'noindex' => true, 'cta' => ['Questions before you pay? We answer day and night.', route('contact'), 'Ask us']])

@php
    $pricing = app(\App\Services\Pricing\PricingService::class);
    $refundable = ['shared', 'cloud'];
    $cycleName = fn (string $c) => ['monthly' => 'Monthly', 'annually' => 'Yearly'][$c] ?? ucfirst(\App\Enums\BillingCycle::from($c)->label());
@endphp

@section('content')
<section class="section-tight" data-reload-on-currency><div class="wrap">
  <h1 style="font-size:clamp(32px,4vw,46px);margin:24px 0 20px">Your cart</h1>
  @error('cycle')<div class="alert" role="alert">{{ $message }}</div>@enderror

  @if (empty($lines))
    <div class="panel center" style="padding:56px 24px">
      <h2>Your cart is empty</h2>
      <p class="lead" style="margin:10px 0 24px">Pick a hosting plan or search for a domain to get started.</p>
      <div class="hero-ctas" style="justify-content:center">
        <a class="btn btn-lime" href="{{ route('hosting.shared') }}#plans">Hosting from <x-price plan="shared-spark" cycle="monthly" /></a>
        <a class="btn btn-outline" href="{{ route('domains.index') }}">Search domains</a>
      </div>
    </div>
  @else
  <div class="cart-layout">
    <div class="cart-items">
      @if ($needs_server)
        <div class="banner warn" role="alert">
          <div><b>Choose the VPS for your management plan.</b> Management runs on a VPS: add one to this order to continue.</div>
          <a class="btn btn-dark btn-sm" href="{{ $pricing->groupUrl('vps') }}">Choose a VPS</a>
        </div>
      @endif

      @foreach ($lines as $line)
        @php
            $isPlan = $line['type'] === 'plan';
            $plan = $isPlan ? $pricing->plan($line['slug']) : null;
            $title = $isPlan ? $pricing->group($line['group'])['name'].' · '.$plan['name'] : $line['domain'];
            $canRefund = $isPlan && in_array($line['group'], $refundable, true);
        @endphp
        <div class="cart-item" data-cart-line>
          <div class="info"><b>{{ $title }}</b>
            <small>
              @if ($isPlan){{ ucfirst($line['detail']) }} · renews at {{ $pricing->format($line['renewal'], $currency, 2) }}
              @else {{ $line['action'] === 'transfer' ? 'Domain transfer' : 'Domain registration' }} · {{ $line['detail'] }} · renews at {{ $pricing->format($line['renewal'], $currency, 2) }}/yr @endif
              @if (($line['setup'] ?? 0) > 0) · includes a one-time setup fee of <x-money :amount="$line['setup']" :currency="$currency" />@endif
            </small>
            @unless ($canRefund)<small style="color:#8A2E1A">Not refundable</small>@endunless
          </div>
          @if ($isPlan && count($cycles[$line['id']] ?? []) > 1)
            <form method="POST" action="{{ route('cart.cycle', $line['id']) }}" style="margin:0">
              @csrf
              <label class="sr-only" for="c-{{ $line['id'] }}">Billing period</label>
              <select id="c-{{ $line['id'] }}" name="cycle" data-autosubmit>
                @foreach ($cycles[$line['id']] as $c => $pct)<option value="{{ $c }}" @selected($c === $line['cycle'])>{{ $cycleName($c) }}@if ($pct > 0) (save {{ $pct }}%)@endif</option>@endforeach
              </select>
              <noscript><button class="btn btn-ghost btn-sm" type="submit">Update</button></noscript>
            </form>
          @endif
          <span class="amt">
            @if ($isPlan && $line['list'] > $line['price'])<s class="muted" style="font-size:14px;font-weight:500"><x-money :amount="$line['list']" :currency="$currency" /></s><br>@endif
            <x-money :amount="$line['amount']" :currency="$currency" />
          </span>
          <form method="POST" action="{{ route('cart.remove', $line['id']) }}" style="margin:0">
            @csrf
            @method('DELETE')
            <button class="link-btn" type="submit">Remove<span class="sr-only"> {{ $title }}</span></button>
          </form>
        </div>
      @endforeach

      @if ($needsDomain)
        <div class="cart-item" style="flex-direction:column;align-items:stretch">
          <div class="info" style="flex:none"><b>Add a domain to your hosting</b><small>.in from <x-tld-price tld="in" />, .com from <x-tld-price tld="com" />. Already own one? Enter it at checkout.</small></div>
          <form class="dsearch" action="{{ route('domains.search') }}" method="get" role="search">
            <label for="cart-q" class="sr-only">Domain name</label>
            <input id="cart-q" name="q" type="text" placeholder="yourbusiness.in" autocomplete="off" required>
            <button class="btn btn-dark" type="submit">Search</button>
          </form>
        </div>
      @endif
      <a href="{{ route('domains.index') }}" style="font-weight:600">+ Add a domain</a>
    </div>

    <aside class="cart-summary" aria-labelledby="summary-title">
      <h2 id="summary-title" style="font-size:24px;margin-bottom:14px">Order summary</h2>
      <div class="sum-row"><span>Subtotal</span><b><x-money :amount="$subtotal" :currency="$currency" /></b></div>
      @if ($discount > 0)<div class="sum-row"><span>Promo {{ $promo->code }}</span><b>&minus;<x-money :amount="$discount" :currency="$currency" /></b></div>@endif
      <div class="sum-row"><span>{{ $gstRate > 0 ? 'Estimated GST ('.rtrim(rtrim(number_format($gstRate, 2), '0'), '.').'%)' : 'GST (0%, export of services)' }}</span><span><x-money :amount="$gst" :currency="$currency" /></span></div>
      <div class="sum-row total"><span>Total</span><span><x-money :amount="$total + $gst" :currency="$currency" /></span></div>
      @if ($savings > 0)<p class="notice" style="margin-top:12px">You save <x-money :amount="$savings" :currency="$currency" />.</p>@endif

      <div style="border-top:1px solid var(--line);margin-top:14px;padding-top:14px">
        @if ($promo && ! $promo_error)
          <div class="sum-row"><span style="font-weight:600">{{ $promo->code }}: {{ $promo->label() }}</span>
            <form method="POST" action="{{ route('cart.promo.remove') }}" style="margin:0">@csrf @method('DELETE')<button class="linkbtn" type="submit">Remove<span class="sr-only"> promo code</span></button></form>
          </div>
        @else
          <form method="POST" action="{{ route('cart.promo') }}" novalidate>
            @csrf
            <div class="field"><label for="promo-code">Promo code</label>
              <div style="display:flex;gap:8px"><input id="promo-code" name="code" value="{{ old('code', $promo?->code) }}" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="32" placeholder="Enter code" data-upper @error('code') aria-invalid="true" @enderror><button class="btn btn-ghost btn-sm" type="submit">Apply</button></div>
              @error('code')<span class="err">{{ $message }}</span>@enderror
              @if ($promo && $promo_error && ! $errors->has('code'))<span class="err">{{ $promo->code }}: {{ $promo_error }}</span>@endif
            </div>
          </form>
        @endif
      </div>

      @if ($needs_server)
        <a class="btn btn-lime btn-block" style="margin-top:18px" href="{{ $pricing->groupUrl('vps') }}">Add a VPS to continue</a>
      @else
        <a class="btn btn-lime btn-block" style="margin-top:18px" href="{{ route('checkout') }}">Continue to checkout</a>
      @endif
      <p class="fineprint">@guest You will log in or create an account next. @endguest Final GST is worked out from your billing address; orders outside India are billed in USD or EUR with no GST. Renewal prices are the same as today's rates. Shared and Cloud hosting: <a href="{{ route('legal.refund') }}">7-day refund</a>. Domains and VPS: not refundable.</p>
    </aside>
  </div>
  @endif
</div></section>
@endsection
