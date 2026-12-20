@php
    $c = config('energyhost.about');
    $brand = config('ambition.brand');
@endphp
@extends('layouts.app', ['title' => 'About '.$brand, 'description' => \App\Support\Copy::text($c['meta_desc'])])

@section('content')
<section class="section-tight"><div class="wrap"><div class="panel-forest" style="padding:64px 48px">
  <p class="eyebrow eyebrow-dark">{{ $c['eyebrow'] }}</p>
  <h1 style="font-size:clamp(36px,5vw,58px);line-height:1.05;margin:18px 0 14px;max-width:860px">{{ $c['title'] }}</h1>
  <p class="lead" style="color:var(--muted-dark);max-width:700px">{{ \App\Support\Copy::text($c['lead']) }}</p>
</div></div></section>

<section class="section"><div class="wrap">
  <x-eh.section-head eyebrow="What we stand for" title="Four promises, kept every month" />
  <div class="grid grid-2" style="margin-top:24px">
    @foreach ($c['values'] as [$ic, $t, $d])
      <div class="card"><span class="icon-box"><x-eh.icon :name="$ic" :size="24" /></span><h3>{{ $t }}</h3><p>{{ $d }}</p></div>
    @endforeach
  </div>
</div></section>

<section class="section"><div class="wrap"><div class="panel split" style="align-items:center">
  <div>
    <p class="eyebrow">The company</p>
    <h2 class="h-section">Who you are buying from</h2>
    <p class="lead">{{ strtr($c['company'], [':legal' => config('ambition.legal_name'), ':address' => config('ambition.address'), ':gstin' => config('ambition.gstin')]) }}</p>
  </div>
  <div class="status-list">
    <div>Billing <span class="pill lime">Monthly or yearly</span></div>
    <div>Invoices <span class="pill">GST invoice</span></div>
    <div>Support <span class="pill">Day and night</span></div>
    <div>Languages <span class="pill">{{ config('ambition.contact.languages') }}</span></div>
  </div>
</div></div></section>
@endsection
