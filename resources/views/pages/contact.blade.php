@php
    $c = config('energyhost.contact');
    $brand = config('ambition.brand');
    $contact = config('ambition.contact');
@endphp
@extends('layouts.app', ['title' => 'Contact '.$brand, 'description' => 'Talk to '.$brand.' about hosting, domains and AI agent VPS.'])

@section('content')
<section class="section-tight"><div class="wrap split" style="gap:20px;margin-top:4px">
  <div class="panel-forest">
    <p class="eyebrow eyebrow-dark">{{ $c['eyebrow'] }}</p>
    <h1 style="font-size:clamp(34px,4.6vw,54px);line-height:1.05;margin:18px 0 14px">{{ $c['title'] }}</h1>
    <p class="lead" style="color:var(--muted-dark)">{{ $c['lead'] }}</p>
    <div class="stack" style="margin-top:28px">
      <div class="row-tile"><span class="ic"><x-eh.icon name="mail" /></span><div><h3>Email</h3><p><a href="mailto:{{ $contact['support_email'] }}" style="color:var(--lime)">{{ $contact['support_email'] }}</a> · sales: <a href="mailto:{{ $contact['sales_email'] }}" style="color:var(--lime)">{{ $contact['sales_email'] }}</a></p></div></div>
      <div class="row-tile"><span class="ic"><x-eh.icon name="chat" /></span><div><h3>Live chat</h3><p>The fastest way to get help. Open the chat at the bottom right of any page. {{ $contact['languages'] }}.</p></div></div>
      @if ($contact['phone'])<div class="row-tile"><span class="ic"><x-eh.icon name="clock" /></span><div><h3>Phone</h3><p><a href="tel:{{ preg_replace('/[^0-9+]/', '', $contact['phone']) }}" style="color:var(--lime)">{{ $contact['phone'] }}</a></p></div></div>@endif
      @php $company = implode(', ', array_filter([config('ambition.legal_name'), config('ambition.address')])); @endphp
      @if ($company || config('ambition.gstin'))
      <div class="row-tile"><span class="ic"><x-eh.icon name="shield" /></span><div><h3>Company</h3><p>{{ $company }}@if (config('ambition.gstin')){{ $company ? ' · ' : '' }}GSTIN {{ config('ambition.gstin') }}@endif</p></div></div>
      @endif
    </div>
  </div>
  <div class="panel">
    @if (session('inquiry_sent'))
      <span class="status ok">Message sent</span>
      <h2 style="font-size:30px;margin:14px 0 8px">Thanks{{ session('inquiry_sent') !== 'there' ? ', '.session('inquiry_sent') : '' }}, we have your message.</h2>
      <p class="lead">{{ $contact['reply_time'] }}</p>
      @if (session('inquiry_id'))<p class="muted" style="margin-top:10px">Your reference: <b>#{{ session('inquiry_id') }}</b></p>@endif
    @else
      <h2 style="font-size:30px;margin-bottom:18px">Send a message</h2>
      <form method="POST" action="{{ route('contact.store') }}" class="form-grid" style="grid-template-columns:1fr" novalidate>
        @csrf
        <x-eh.field name="department" label="What is it about?" type="select" :options="$contact['departments']" required />
        <div class="form-grid">
          <x-eh.field name="name" label="Name" required autocomplete="name" :value="auth()->user()?->name" />
          <x-eh.field name="email" label="Email" type="email" required autocomplete="email" :value="auth()->user()?->email" />
        </div>
        <div class="form-grid">
          <x-eh.field name="phone" label="Phone (optional)" type="tel" autocomplete="tel" />
          <x-eh.field name="company" label="Company (optional)" autocomplete="organization" />
        </div>
        <x-eh.field name="gstin" label="GSTIN (optional)" hint="Only if you need a GST quote." maxlength="15" />
        <x-eh.field name="subject" label="Subject" required :value="request('subject')" />
        <x-eh.field name="message" label="Message" type="textarea" required />
        <div class="hp" aria-hidden="true"><label for="website">Website</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
        <button class="btn btn-lime" type="submit">Send message</button>
        <p class="muted" style="font-size:13px">Our emails never ask for your password or card details.</p>
      </form>
    @endif
  </div>
</div></section>
@endsection
