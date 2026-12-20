@extends('layouts.app', ['title' => 'Checkout: billing address', 'noindex' => true])

@section('content')
<section class="section-tight"><div class="wrap" style="max-width:900px">
  <p class="eyebrow" style="margin-top:24px">Step 2 of 3 · Billing address</p>
  <h1 style="font-size:clamp(30px,4vw,42px);margin:14px 0 8px">Billing address</h1>
  <p class="lead" style="margin-bottom:20px">Printed on your GST invoice. Your country sets the billing currency (rupees in India; US dollars elsewhere, or euros if you chose EUR) and your state decides how GST is split.</p>
  <form method="POST" action="{{ route('checkout.address') }}" class="panel" novalidate>
    @csrf
    <x-eh.billing-fields :user="$user" />
    <div class="hero-ctas" style="margin-top:24px">
      <button class="btn btn-lime" type="submit">Continue to review</button>
      <a class="btn btn-outline" href="{{ route('cart.index') }}">Back to cart</a>
    </div>
  </form>
</div></section>
@endsection
