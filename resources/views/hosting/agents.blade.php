@php
    use App\Support\Copy;
    $c = config('energyhost.agents');
@endphp
@extends('layouts.app', [
    'title' => Copy::text($c['meta_title']),
    'description' => Copy::text($c['meta_desc']),
    'active' => 'agents',
    'cta' => $c['cta'],
])

@section('content')
<x-product.schema group="agent" />
<x-eh.hero :hero="$c['hero']" />

<section class="section" id="agents"><div class="wrap">
  <x-eh.section-head :eyebrow="$c['pick'][0]" :title="$c['pick'][1]" :lead="$c['pick'][2]" />
  <div class="grid grid-3">
    @foreach (config('energyhost.agent_list') as [$key, $n, $kind, $d, $ic, $strip])
      @php $from = app(\App\Services\Pricing\PricingService::class)->plan('agent-'.$key.'-volt') ? 'agent-'.$key.'-volt' : 'vps-volt'; @endphp
      <article class="plan">
        <div class="strip" style="background:{{ $strip }}"></div>
        <div class="body">
          <span class="icon-box"><x-eh.icon :name="$ic" :size="24" /></span>
          <h3 style="font-size:26px">{{ $n }}</h3>
          <p style="font-weight:600">{{ $kind }}</p>
          <p class="desc" style="line-height:1.55">{{ $d }}</p>
          <p class="price" style="margin-top:auto"><b style="font-size:40px"><x-price :plan="$from" cycle="monthly" /></b> <span>/month onwards</span></p>
          <a class="btn btn-ghost btn-block" href="{{ route('hosting.agent.'.$key) }}#plans">See {{ $n }} plans</a>
        </div>
      </article>
    @endforeach
  </div>
</div></section>

<x-eh.steps :eyebrow="$c['steps'][0]" :title="$c['steps'][1]" :steps="$c['steps'][2]" />
<x-eh.dark-tiles :eyebrow="$c['tiles'][0]" :title="$c['tiles'][1]" :lead="$c['tiles'][2]" :tiles="$c['tiles'][3]" />
<x-eh.compare-table :title="$c['compare'][0]" :plans="['agent-n8n-volt', 'agent-n8n-thunder', 'agent-n8n-titan']" :rows="$c['compare'][1]" :note="$c['compare'][2]" />
<x-eh.faq :title="$c['faq_title']" :items="$c['faq']" />
@endsection
