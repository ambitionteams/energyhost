@php $c = config('energyhost.transfer'); @endphp
@extends('layouts.app', ['title' => \App\Support\Copy::text($c['meta_title']), 'description' => \App\Support\Copy::text($c['meta_desc']), 'active' => 'domains', 'cta' => $c['cta']])

@section('content')
<section class="section-tight"><div class="wrap"><div class="panel-forest center" style="padding:64px 32px">
  <p class="eyebrow eyebrow-dark">{{ $c['eyebrow'] }}</p>
  <h1 style="font-size:clamp(36px,5vw,58px);line-height:1.05;margin:18px auto 14px;max-width:820px">{{ \App\Support\Copy::text($c['title']) }}</h1>
  <p class="lead" style="color:var(--muted-dark);max-width:620px;margin:0 auto 28px">{{ $c['lead'] }}</p>
  <form class="dsearch" method="POST" action="{{ route('cart.add') }}" style="max-width:900px;margin:0 auto;background:#fff;padding:8px;border-radius:999px">
    @csrf
    <input type="hidden" name="type" value="domain">
    <input type="hidden" name="action" value="transfer">
    <label for="domain" class="sr-only">Domain to transfer</label>
    <input id="domain" name="domain" type="text" value="{{ old('domain', request('domain')) }}" placeholder="yourdomain.com" required autocomplete="off" autocapitalize="none" spellcheck="false" style="border:0;background:#fff" @error('domain') aria-invalid="true" @enderror>
    <label for="epp_code" class="sr-only">Transfer (EPP) code</label>
    <input id="epp_code" name="epp_code" type="text" placeholder="EPP / auth code" required autocomplete="off" autocapitalize="none" spellcheck="false" style="border:0;background:#fff;border-left:1px solid var(--line)" @error('epp_code') aria-invalid="true" @enderror>
    <button class="btn btn-lime" type="submit">Transfer</button>
  </form>
  @if ($errors->any())
    <div class="alert" role="alert" style="max-width:900px;margin:16px auto 0;text-align:left">@foreach ($errors->all() as $m)<div>{{ $m }}</div>@endforeach</div>
  @endif
  <p style="margin-top:16px;font-size:14px;color:var(--muted-dark)">The EPP code is stored encrypted and used only to request this transfer. A transfer adds one year to the domain.</p>
</div></div></section>

<x-eh.steps :eyebrow="$c['steps'][0]" :title="$c['steps'][1]" :steps="$c['steps'][2]" />
<x-eh.faq :title="$c['faq_title']" :items="$c['faq']" />
@endsection
