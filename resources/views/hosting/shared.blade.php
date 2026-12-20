@php
    use App\Support\Copy;
    $c = config('energyhost.shared');
    $cap = number_format((int) config('ambition.spark_lifetime_cap', 1000));
@endphp
@extends('layouts.app', [
    'title' => Copy::text($c['meta_title']),
    'description' => Copy::text($c['meta_desc']),
    'active' => 'shared',
    'cta' => $c['cta'],
])

@section('content')
<x-product.schema group="shared" />
<x-eh.hero :hero="$c['hero']" />

<section class="section" id="plans"><div class="wrap">
  <x-eh.section-head :eyebrow="$c['plans_eyebrow']" :title="$c['plans_title']" />
  <x-eh.plans group="shared" :badges="$c['badges']" :setup="$c['setup']" />
  <p class="fineprint center">{{ Copy::html(str_replace(':cap', $cap, $c['fineprint'])) }}</p>
</div></section>

<x-eh.feature-cards :eyebrow="$c['features'][0]" :title="$c['features'][1]" :cards="$c['features'][2]" />

<section class="section"><div class="wrap"><div class="panel">
  <h2 class="h-section" style="margin-top:0">{{ $c['which']['title'] }}</h2>
  <p class="lead" style="margin-bottom:30px">{{ $c['which']['lead'] }}</p>
  <div class="grid grid-3">
    @foreach ($c['which']['items'] as [$n, $color, $why])
      <div style="border:1px solid var(--line);border-top:6px solid {{ $color }};border-radius:22px;padding:26px">
        <h3 style="font-size:22px">Choose {{ $n }} if…</h3>
        <ul style="margin:14px 0 0;padding-left:18px;color:#3D4642;line-height:1.8">@foreach ($why as $w)<li>{{ $w }}</li>@endforeach</ul>
      </div>
    @endforeach
  </div>
</div></div></section>

<x-eh.dark-tiles :eyebrow="$c['tiles'][0]" :title="$c['tiles'][1]" :lead="$c['tiles'][2]" :tiles="$c['tiles'][3]" />

<section class="section"><div class="wrap grid grid-2" style="gap:18px">
  <div class="panel" style="padding:40px">
    <p class="eyebrow">{{ $c['email'][0] }}</p>
    <h2 style="font-size:32px;margin:16px 0 12px">{{ $c['email'][1] }}</h2>
    <p class="lead" style="margin-bottom:22px">{{ $c['email'][2] }}</p>
    <ul class="checklist">@foreach ($c['email'][3] as $it)<li>{{ $it }}</li>@endforeach</ul>
  </div>
  <div class="panel" style="padding:40px">
    <p class="eyebrow">{{ $c['dev'][0] }}</p>
    <h2 style="font-size:32px;margin:16px 0 12px">{{ $c['dev'][1] }}</h2>
    <p class="lead" style="margin-bottom:22px">{{ $c['dev'][2] }}</p>
    <div class="grid" style="grid-template-columns:repeat(2,minmax(0,1fr));gap:10px">
      @foreach ($c['dev'][3] as $t)<span style="background:var(--bg);border-radius:14px;padding:14px 16px;font-weight:600">{{ $t }}</span>@endforeach
    </div>
  </div>
</div></section>

<x-eh.steps :eyebrow="$c['steps'][0]" :title="$c['steps'][1]" :steps="$c['steps'][2]" />
<x-eh.forest-band :band="$c['band']" />
<x-eh.compare-table :title="$c['compare'][0]" :plans="['shared-spark', 'shared-boost', 'shared-power']" :rows="$c['compare'][1]" :note="$c['compare'][2]" />
<x-eh.faq :title="$c['faq_title']" :items="$c['faq']" />
@endsection
