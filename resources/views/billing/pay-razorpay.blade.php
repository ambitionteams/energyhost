{{-- Razorpay Standard Checkout: the modal opens automatically; its handler posts the signed result to the callback form. --}}
@extends('layouts.app', ['title' => 'Pay securely', 'noindex' => true])

@push('head')
    <script src="https://checkout.razorpay.com/v1/checkout.js" data-razorpay-sdk defer></script>
@endpush

@section('content')
<x-eh.auth title="Complete your payment" eyebrow="Secure payment" lead="Pay with UPI, RuPay, cards or net banking in the secure Razorpay window.">
  <div data-razorpay="{{ json_encode($options, JSON_UNESCAPED_SLASHES) }}" data-callback-form="#rzp-callback">
    <div class="notice"><span class="muted">{{ $invoice->displayNumber() }}</span><br><b style="font-family:var(--display);font-size:32px"><x-money :amount="$invoice->total" :currency="$invoice->currency" /></b></div>
    <button type="button" class="btn btn-lime btn-block" style="margin-top:18px" data-razorpay-open>Open payment window</button>
    <form id="rzp-callback" method="POST" action="{{ route('invoices.razorpay.callback', $invoice) }}" hidden>
      @csrf
      <input type="hidden" name="razorpay_payment_id">
      <input type="hidden" name="razorpay_order_id">
      <input type="hidden" name="razorpay_signature">
    </form>
  </div>
  <x-slot:footer><a href="{{ route('dashboard.invoices.show', $invoice) }}">Pay later from your invoice</a></x-slot:footer>
</x-eh.auth>
@endsection
