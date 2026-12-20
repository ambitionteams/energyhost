{{-- VPS and AI agent pages (/vps-hosting, /n8n-hosting, /hermes-hosting, /openclaw-hosting): original includes/vps_page.php. --}}
@php
    use App\Support\Copy;
    $P = config('energyhost.vps_pages.'.$page);
    $agent = $P['agent'];
    $group = $agent === 'vps' ? 'vps' : 'agent';
    $slugs = $agent === 'vps' ? ['vps-volt', 'vps-thunder', 'vps-titan'] : ["agent-{$agent}-volt", "agent-{$agent}-thunder", "agent-{$agent}-titan"];
    // Plan cards: every plan on sale in the group (plans staff add in the Pricing Manager appear here too); the compare
    // table keeps the three catalogue plans its spec rows describe.
    $prefix = $agent === 'vps' ? 'vps-' : "agent-{$agent}-";
    $cards = array_values(array_filter(array_column(app(\App\Services\Pricing\PricingService::class)->plans($group), 'slug'), fn ($s) => str_starts_with($s, $prefix)));
    $agentName = collect(config('energyhost.agent_list'))->firstWhere(0, $agent)[1] ?? null;
    $others = array_filter(config('energyhost.agent_list'), fn ($a) => $a[0] !== $agent);
@endphp
@extends('layouts.app', [
    'title' => Copy::text($P['meta_title']),
    'description' => Copy::text($P['meta_desc']),
    'active' => $agent === 'vps' ? null : 'agents',
    'cta' => [$P['cta_title'], '#plans', 'Choose a plan'],
])

@section('content')
<x-product.schema :group="$group" />
<x-eh.hero :hero="$P['hero']" />

<section class="section" id="plans"><div class="wrap">
  <x-eh.section-head :eyebrow="$P['plans_eyebrow']" :title="$P['plans_title']" :lead="$P['plans_lead']" />
  <x-eh.plans :plans="$cards ?: $slugs" :badges="config('energyhost.vps_badges')" :setup="config('energyhost.vps_setup')" />
  <p class="fineprint center">Unmanaged VPS: you get root access and manage the server yourself. @if ($agentName)We install {{ $agentName }} once, with HTTPS and login. @endif Setup takes a minimum of 4 and a maximum of 24 hours after payment. VPS plans are not refundable.</p>
</div></section>

@if (! empty($P['what']))
<section class="section"><div class="wrap"><div class="panel split" style="align-items:center">
  <div>
    <p class="eyebrow">{{ $P['what']['eyebrow'] }}</p>
    <h2 class="h-section">{{ $P['what']['title'] }}</h2>
    <p class="lead">{{ $P['what']['text'] }}</p>
  </div>
  <div class="status-list">
    @foreach ($P['what']['facts'] as [$k, $v, $lime])<div>{{ $k }} <span @class(['pill', 'lime' => $lime])>{{ $v }}</span></div>@endforeach
  </div>
</div></div></section>
@endif

<x-eh.feature-cards :eyebrow="$P['features_eyebrow']" :title="$P['features_title']" :cards="$P['features']" />
<x-eh.steps eyebrow="How it works" :title="$P['steps_title']" :steps="$P['steps']" />
<x-eh.dark-tiles eyebrow="Responsibilities, in plain words" title="What we do, and what stays with you" lead="Clear lines keep your server safe and your bill predictable." :tiles="$P['resp']" />

<section class="section"><div class="wrap"><div class="panel">
  <h2 class="h-section" style="margin-top:0">Other agents on the same plans</h2>
  <p class="lead" style="margin-bottom:24px">Volt, Thunder and Titan run every agent we install. Pick the one that fits your work.</p>
  <div class="grid grid-3">
    @foreach ($others as [$key, $n, $kind, $d, $ic])
      <a href="{{ route('hosting.agent.'.$key) }}" style="text-decoration:none;color:var(--ink);border:1px solid var(--line);border-radius:22px;padding:24px;display:flex;flex-direction:column;gap:8px">
        <span class="icon-box"><x-eh.icon :name="$ic" :size="24" /></span><b style="font-family:var(--display);font-size:22px;font-weight:600">{{ $n }}</b><span class="muted">{{ $d }}</span><span style="font-weight:600">View plans →</span>
      </a>
    @endforeach
    @if ($agent !== 'vps')
      <a href="{{ route('hosting.vps') }}" style="text-decoration:none;color:var(--ink);border:1px solid var(--line);border-radius:22px;padding:24px;display:flex;flex-direction:column;gap:8px">
        <span class="icon-box"><x-eh.icon name="server" :size="24" /></span><b style="font-family:var(--display);font-size:22px;font-weight:600">Plain VPS</b><span class="muted">Just the server and root access. Install anything.</span><span style="font-weight:600">View plans →</span>
      </a>
    @endif
  </div>
</div></div></section>

<x-eh.compare-table title="Compare VPS plans" :plans="$slugs" :rows="config('energyhost.vps_compare')" note="Prices excluding 18% GST." />
<x-eh.faq :title="$P['faq_title']" :items="$P['faq']" />
@endsection
