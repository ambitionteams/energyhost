@extends('layouts.app', ['title' => 'Test payment', 'noindex' => true])

@section('content')
<x-eh.auth title="Test payment" eyebrow="Test mode" lead="Simulated gateway for development. No money moves. It is switched off in production.">
  <div class="notice warn"><span class="muted">{{ $invoice->displayNumber() }}</span><br><b style="font-family:var(--display);font-size:32px"><x-money :amount="$invoice->total" :currency="$invoice->currency" /></b></div>
  <form method="POST" action="{{ route('invoices.test.complete', $invoice) }}" style="margin-top:18px">@csrf<input type="hidden" name="outcome" value="success"><button class="btn btn-lime btn-block" type="submit">Simulate a successful payment</button></form>
  <form method="POST" action="{{ route('invoices.test.complete', $invoice) }}" style="margin-top:10px">@csrf<input type="hidden" name="outcome" value="failure"><button class="btn btn-ghost btn-block" type="submit">Simulate a failed payment</button></form>
  <x-slot:footer><a href="{{ route('dashboard.invoices.show', $invoice) }}">Cancel and go to the invoice</a></x-slot:footer>
</x-eh.auth>
@endsection
