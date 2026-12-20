@extends('layouts.app', ['title' => 'Checkout: review and pay', 'noindex' => true])

@php
    $pricing = app(\App\Services\Pricing\PricingService::class);
    $snap = $user->billingSnapshot();
    $selected = old('gateway', $gateways ? array_key_first($gateways) : 'wallet');
@endphp

@section('content')
<section class="section-tight" data-checkout><div class="wrap">
  <p class="eyebrow" style="margin-top:24px">Step 3 of 3 · Review and pay</p>
  <h1 style="font-size:clamp(30px,4vw,42px);margin:14px 0 20px">Review and pay</h1>

  @if ($errors->has('cart'))
    <div class="alert" role="alert">@foreach ($errors->get('cart') as $msg)<div>{{ $msg }}</div>@endforeach <a href="{{ route('cart.index') }}">Go to cart</a></div>
  @endif

  <form method="POST" action="{{ route('checkout.store') }}" class="cart-layout" novalidate>
    @csrf
    <div class="cart-items">
      <div class="panel" style="padding:28px">
        <h2 style="font-size:24px">Your order</h2>
        @if ($currencySwitched)<div class="notice" style="margin-top:12px">Billed in {{ $currency }} because your billing address is {{ $user->isIndian() ? 'in India' : 'outside India' }}.</div>@endif
        @foreach ($lines as $line)
          <div style="border-top:1px solid var(--line);padding:16px 0;margin-top:12px">
            <div class="sum-row" style="padding:0"><b>{{ $line['title'] }}</b><b><x-money :amount="$line['amount']" :currency="$currency" /></b></div>
            <p class="muted" style="font-size:14px">{{ $line['detail'] }}. Renews at {{ $pricing->format($line['renewal'], $currency, 2) }}{{ $line['type'] === 'domain' ? '/yr' : '' }}.@if (($line['setup'] ?? 0) > 0) Includes a one-time setup fee of {{ $pricing->format($line['setup'], $currency, 2) }}.@endif</p>
            @if ($line['type'] === 'plan')
              <x-eh.field :name="'plan_domain['.$line['id'].']'" :id="'pd-'.$line['id']" label="Domain for this plan (optional)" :value="$suggestedDomains[$line['id']] ?? null" placeholder="yourbusiness.in" autocomplete="off" spellcheck="false" style="margin-top:12px;max-width:420px" />
            @endif
          </div>
        @endforeach
      </div>

      <div class="panel" style="padding:28px">
        <div class="sum-row" style="padding:0"><h2 style="font-size:24px">Billing address</h2><a href="{{ route('checkout', ['edit' => 1]) }}" style="font-weight:600">Change</a></div>
        <p style="margin-top:10px;font-weight:600">{{ $snap['company'] ?: $snap['name'] }}</p>
        <p class="muted">{{ implode(', ', $snap['address']) }}</p>
        @if ($snap['gstin'])<p class="muted">GSTIN <b style="color:var(--ink)">{{ $snap['gstin'] }}</b></p>@endif
      </div>

      <div class="panel" style="padding:28px">
        <h2 style="font-size:24px;margin-bottom:14px">Payment method</h2>
        @if ($gateways || $walletCanPay)
          <fieldset class="radio-cards" style="border:0;padding:0;margin:0">
            <legend class="sr-only">Payment method</legend>
            @foreach ($gateways as $key => $gateway)
              <label><input type="radio" name="gateway" value="{{ $key }}" @checked($selected === $key)><span><b style="display:block">{{ $gateway->label() }}</b><span class="muted" style="font-size:14px">{{ $gateway->methods() }}</span></span></label>
            @endforeach
            <x-eh.wallet-option :can-pay="$walletCanPay" :checked="$selected === 'wallet'" :currency="$currency" />
          </fieldset>
          @error('gateway')<p class="alert" style="margin-top:12px">{{ $message }}</p>@enderror
          @if (isset($gateways['test']))<p class="notice warn" style="margin-top:12px">Test mode is on: the simulated gateway moves no money.</p>@endif
        @else
          <p class="muted">Online payment for {{ $currency }} is not set up yet. Place the order and email <a href="mailto:{{ config('ambition.contact.billing_email') }}">{{ config('ambition.contact.billing_email') }}</a> for bank transfer details.</p>
        @endif
        <p class="pay-note">Payments are verified on our server before anything is set up. We never see or store your card or UPI details.</p>
      </div>
    </div>

    <aside class="cart-summary" aria-labelledby="h-summary">
      <h2 id="h-summary" style="font-size:24px;margin-bottom:14px">Summary</h2>
      @if ($discount > 0)
        <div class="sum-row"><span>Items</span><span><x-money :amount="$subtotal" :currency="$currency" /></span></div>
        <div class="sum-row"><span>Promo {{ $promo->code }}</span><span>&minus;<x-money :amount="$discount" :currency="$currency" /></span></div>
      @endif
      <div class="sum-row"><span>Subtotal</span><b><x-money :amount="$totals['subtotal']" :currency="$currency" /></b></div>
      @foreach ($taxLines as [$label, $amount])<div class="sum-row"><span>{{ $label }}</span><span><x-money :amount="$amount" :currency="$currency" /></span></div>@endforeach
      <div class="sum-row total"><span>Total</span><span><x-money :amount="$totals['total']" :currency="$currency" /></span></div>
      @if ($promo && $promoError)<p class="notice warn" style="margin-top:10px">{{ $promo->code }}: {{ $promoError }} It won't be applied. <a href="{{ route('cart.index') }}">Change it in your cart</a>.</p>@endif
      <p class="fineprint">Place of supply: {{ $totals['place_of_supply'] }}.
        @if ($totals['type'] === 'intra') Same state as us, so GST is split into CGST and SGST.
        @elseif ($totals['type'] === 'inter') Another state, so IGST applies.
        @else Export of services: zero-rated, no GST. @endif</p>
      <label class="check-row" style="margin-top:16px">
        <input type="checkbox" name="terms" value="1" @checked(old('terms')) @error('terms') aria-invalid="true" @enderror>
        <span>I agree to the <a href="{{ route('legal.terms') }}">terms of service</a> and <a href="{{ route('legal.refund') }}">refund policy</a>.</span>
      </label>
      @error('terms')<p class="alert" style="margin-top:10px">{{ $message }}</p>@enderror
      <button class="btn btn-lime btn-block" style="margin-top:18px" type="submit" @disabled(! $gateways && ! $walletCanPay)>Place order and pay</button>
      <p class="fineprint center">Secure payment. Your services start as soon as it clears.</p>
    </aside>
  </form>
</div></section>
@endsection
