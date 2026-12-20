@php
    use App\Support\Copy;
    $c = config('energyhost.cloud');
@endphp
@extends('layouts.app', [
    'title' => Copy::text($c['meta_title']),
    'description' => Copy::text($c['meta_desc']),
    'active' => 'cloud',
    'cta' => $c['cta'],
])

@section('content')
<x-product.schema group="cloud" />
<x-eh.hero :hero="$c['hero']" />

<section class="section" id="plans"><div class="wrap">
  <x-eh.section-head :eyebrow="$c['plans_eyebrow']" :title="$c['plans_title']" />
  <x-eh.plans group="cloud" :badges="$c['badges']" :setup="$c['setup']" />
  <p class="fineprint center">{{ $c['fineprint'] }}</p>
</div></section>

<x-eh.feature-cards :eyebrow="$c['features'][0]" :title="$c['features'][1]" :cards="$c['features'][2]" />
<x-eh.dark-tiles :eyebrow="$c['tiles'][0]" :title="$c['tiles'][1]" :lead="$c['tiles'][2]" :tiles="$c['tiles'][3]" />

<section class="section"><div class="wrap"><div class="panel">
  <h2 class="h-section" style="margin-top:0">{{ $c['versus']['title'] }}</h2>
  <p class="lead" style="margin-bottom:30px">{{ $c['versus']['lead'] }}</p>
  <div class="grid grid-2">
    <div style="border:1px solid var(--line);border-top:6px solid var(--mint);border-radius:22px;padding:26px">
      <h3 style="font-size:22px">{{ $c['versus']['shared'][0] }}</h3>
      <ul style="margin:14px 0 0;padding-left:18px;color:#3D4642;line-height:1.8">@foreach ($c['versus']['shared'][1] as $w)<li>{{ $w }}</li>@endforeach</ul>
      <a class="btn btn-ghost" style="margin-top:18px" href="{{ route('hosting.shared') }}">{{ $c['versus']['shared'][2] }}</a>
    </div>
    <div style="border:1px solid var(--line);border-top:6px solid var(--lime);border-radius:22px;padding:26px">
      <h3 style="font-size:22px">{{ $c['versus']['cloud'][0] }}</h3>
      <ul style="margin:14px 0 0;padding-left:18px;color:#3D4642;line-height:1.8">@foreach ($c['versus']['cloud'][1] as $w)<li>{{ $w }}</li>@endforeach</ul>
      <a class="btn btn-lime" style="margin-top:18px" href="#plans">{{ $c['versus']['cloud'][2] }}</a>
    </div>
  </div>
</div></div></section>

<x-eh.steps :eyebrow="$c['steps'][0]" :title="$c['steps'][1]" :steps="$c['steps'][2]" />
<x-eh.compare-table :title="$c['compare'][0]" :plans="['cloud-charge', 'cloud-surge', 'cloud-turbo']" :rows="$c['compare'][1]" :note="$c['compare'][2]" />
<x-eh.faq :title="$c['faq_title']" :items="$c['faq']" />
@endsection
