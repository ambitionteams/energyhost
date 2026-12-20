@php
    use App\Support\Copy;
    $c = config('energyhost.home');
    $pricing = app(\App\Services\Pricing\PricingService::class);
@endphp
@extends('layouts.app', [
    'title' => Copy::text($c['meta_title']),
    'description' => Copy::text($c['meta_desc']),
])

@section('content')
<x-eh.hero :hero="$c['hero']" />

{{-- Renewal comparison --}}
<section class="section-tight"><div class="wrap split" style="gap:20px">
  <div class="panel" style="padding:40px;display:flex;flex-direction:column;justify-content:center">
    <p class="eyebrow" style="align-self:flex-start">{{ $c['renewal']['eyebrow'] }}</p>
    <h2 class="h-section" style="font-size:clamp(28px,3.4vw,40px)">{{ $c['renewal']['title'] }}</h2>
    <p class="lead">{{ Copy::html($c['renewal']['text']) }}</p>
  </div>
  <div class="meter">
    <small style="letter-spacing:.08em;text-transform:uppercase">{{ $c['renewal']['meter_label'] }}</small>
    <div class="cols">
      <div><p style="color:var(--muted-dark);font-size:14px;margin-bottom:14px">{{ $c['renewal']['typical']['label'] }}</p>
        <div class="bars">
          <div class="bar"><span style="color:var(--muted-dark)">{{ $c['renewal']['typical']['intro'] }}</span><div style="height:42px;background:#3A5248"></div><small>Yr 1</small></div>
          <div class="bar"><span style="color:var(--red-soft)">{{ $c['renewal']['typical']['renewal'] }}</span><div style="height:144px;background:#6B4A42"></div><small>Renewal</small></div>
        </div></div>
      <div><p style="font-size:14px;font-weight:600;margin-bottom:14px">{{ config('ambition.brand') }} {{ $pricing->plan('shared-spark')['name'] ?? 'Spark' }}</p>
        <div class="bars">
          <div class="bar"><span style="color:var(--lime)"><x-price plan="shared-spark" cycle="monthly" /></span><div style="height:26px;background:var(--lime)"></div><small>Yr 1</small></div>
          <div class="bar"><span style="color:var(--lime)"><x-price plan="shared-spark" cycle="monthly" field="renewal_per_unit" /></span><div style="height:26px;background:var(--lime)"></div><small>Renewal</small></div>
        </div></div>
    </div>
    <p style="margin-top:20px"><small>{{ $c['renewal']['note'] }}</small></p>
  </div>
</div></section>

{{-- Trust strip --}}
<section class="section-tight"><div class="wrap trust">
  @foreach ($c['trust'] as [$small, $big])<div><small>{{ $small }}</small><b>{{ $big }}</b></div>@endforeach
</div></section>

{{-- Domain search --}}
<section class="section-tight" id="domains"><div class="wrap"><div class="panel" style="padding:32px 40px">
  <form class="dsearch" action="{{ route('domains.search') }}" method="get" role="search">
    <label for="q" style="font-family:var(--display);font-weight:600;font-size:22px;margin-right:8px">Find your domain</label>
    <input id="q" name="q" type="text" placeholder="yourbusiness" autocomplete="off" required>
    <button class="btn btn-dark" type="submit">Search</button>
  </form>
  <div class="tld-chips">
    @foreach (config('ambition.domains.hero_tlds') as $t)
      @if ($pricing->tld($t))<span>.{{ $t }} <b><x-tld-price :tld="$t" /></b>/yr</span>@endif
    @endforeach
    <span style="background:none">Renewal price shown before you pay.</span>
  </div>
</div></div></section>

{{-- Products --}}
<section class="section" id="plans"><div class="wrap">
  <x-eh.section-head :eyebrow="$c['products']['eyebrow']" :title="$c['products']['title']" :lead="$c['products']['lead']" />
  <div class="grid grid-3">
    @foreach ($c['products']['items'] as [$name, $desc, $group, $route, $strip, $dark])
      @php $from = $pricing->cheapestPlan($group); @endphp
      <article @class(['plan', 'featured' => $dark])>
        <div class="strip" style="background:{{ $strip }}"></div>
        <div class="body">
          <h3 style="font-size:24px">{{ $name }}</h3>
          <p class="desc" style="line-height:1.55">{{ $desc }}</p>
          <p style="margin-top:auto;font-size:15px">Starting from</p>
          <p class="price"><b style="font-size:44px{{ $dark ? ';color:var(--lime)' : '' }}">@if ($from)<x-price :plan="$from" cycle="monthly" />@endif</b> <span>/month</span></p>
          <a @class(['btn btn-block', 'btn-lime' => $dark, 'btn-ghost' => ! $dark]) href="{{ route($route) }}">See plans</a>
        </div>
      </article>
    @endforeach
  </div>
</div></section>

<x-eh.forest-band :band="$c['help_band']" />

{{-- Why (dark split) --}}
<section class="section"><div class="wrap"><div class="panel-dark split">
  <div>
    <h2 class="h-section" style="font-size:clamp(32px,4vw,50px);line-height:1.05;margin-top:0">{{ $c['why']['title'] }}</h2>
    <p class="lead" style="margin:20px 0 32px;max-width:460px">{{ $c['why']['text'] }}</p>
    <a class="btn btn-lime btn-arrow" href="{{ route('hosting.shared') }}#plans">{{ $c['why']['cta'] }}<span class="dot"><x-eh.icon name="arrow" stroke="#fff" :size="16" /></span></a>
  </div>
  <div class="stack">
    @foreach ($c['why']['rows'] as [$ic, $t, $d])
      <div class="row-tile"><span class="ic"><x-eh.icon :name="$ic" /></span><div><h3>{{ $t }}</h3><p>{{ $d }}</p></div></div>
    @endforeach
  </div>
</div></div></section>

{{-- Tabs --}}
<section class="section"><div class="wrap">
  <div class="center">
    <p class="eyebrow">{{ $c['tabs']['eyebrow'] }}</p>
    <h2 class="h-section" style="margin-bottom:26px">{{ $c['tabs']['title'] }}</h2>
    <div class="tabs" role="tablist" aria-label="Topics">
      @foreach (array_keys($c['tabs']['lists']) as $i => $label)
        @php $id = \Illuminate\Support\Str::slug($label); @endphp
        <button type="button" role="tab" id="tab-{{ $id }}" aria-controls="panel-{{ $id }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}" tabindex="{{ $i === 0 ? '0' : '-1' }}">{{ $label }}</button>
      @endforeach
    </div>
  </div>
  <div class="panel split" style="margin-top:32px;padding:44px 48px;align-items:center">
    <div>
      @foreach ($c['tabs']['lists'] as $label => $items)
        @php $id = \Illuminate\Support\Str::slug($label); @endphp
        <div class="tabpanel" role="tabpanel" id="panel-{{ $id }}" aria-labelledby="tab-{{ $id }}" @if (! $loop->first) hidden @endif>
          <h3 style="font-size:30px;margin-bottom:18px">{{ $label }}</h3>
          <ul class="checklist">@foreach ($items as $it)<li>{{ $it }}</li>@endforeach</ul>
        </div>
      @endforeach
    </div>
    <div class="status-list">
      @foreach ($c['tabs']['status'] as [$k, $v, $lime])<div>{{ $k }} <span @class(['pill', 'lime' => $lime])>{{ $v }}</span></div>@endforeach
    </div>
  </div>
</div></section>

{{-- AI agents teaser --}}
<section class="section"><div class="wrap"><div class="panel-forest">
  <p class="eyebrow eyebrow-dark">{{ $c['agents']['eyebrow'] }}</p>
  <h2 class="h-section" style="font-size:clamp(32px,4.4vw,54px);line-height:1.05;max-width:820px">{{ $c['agents']['title'] }}</h2>
  <p class="lead" style="max-width:700px;margin-bottom:40px">{{ $c['agents']['text'] }}</p>
  <div class="grid grid-3">
    @foreach (config('energyhost.agent_list') as [$key, $n, $kind, $text, $ic])
      @php $agentFrom = $pricing->plan('agent-'.$key.'-volt') ? 'agent-'.$key.'-volt' : 'vps-volt'; @endphp
      <a href="{{ route('hosting.agent.'.$key) }}" style="text-decoration:none;color:var(--ink);background:#fff;border-radius:22px;padding:26px;display:flex;flex-direction:column;gap:10px">
        <span class="icon-box"><x-eh.icon :name="$ic" :size="24" /></span>
        <b style="font-family:var(--display);font-size:24px;font-weight:600">{{ $n }}</b>
        <span class="muted">{{ $kind }} · from <x-price :plan="$agentFrom" cycle="monthly" />/mo</span>
        <span style="font-weight:600;margin-top:6px">View plans →</span>
      </a>
    @endforeach
  </div>
  <p style="margin-top:22px;font-size:13px;color:#9FB8AD">{{ $c['agents']['note'] }}</p>
</div></div></section>

{{-- What people build --}}
<section class="section"><div class="wrap">
  <h2 class="h-section center" style="margin-bottom:28px">{{ $c['build']['title'] }}</h2>
  <div class="grid grid-3">
    @foreach ($c['build']['cards'] as [$ic, $t, $d])
      <div class="card"><span class="icon-box"><x-eh.icon :name="$ic" :size="24" /></span><h3>{{ $t }}</h3><p>{{ $d }}</p></div>
    @endforeach
  </div>
</div></section>

{{-- Payments --}}
<section class="section"><div class="wrap"><div class="panel band" style="padding:36px 44px">
  <div>
    <h2 style="font-size:30px">{{ $c['payments'][0] }}</h2>
    <p class="lead" style="margin-top:10px">{{ $c['payments'][1] }}</p>
  </div>
  <div style="display:flex;flex-wrap:wrap;gap:10px">
    @foreach ($c['payments'][2] as $m)<span class="pill" style="background:var(--bg);color:var(--ink);padding:12px 20px">{{ $m }}</span>@endforeach
  </div>
</div></div></section>

<x-eh.faq :title="$c['faq_title']" :items="$c['faq']" />
@endsection
