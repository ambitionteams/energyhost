@php
    use App\Support\Copy;
    $c = config('energyhost.domains');
    $pricing = app(\App\Services\Pricing\PricingService::class);
@endphp
@extends('layouts.app', ['title' => $c['meta_title'], 'description' => $c['meta_desc'], 'active' => 'domains', 'cta' => $c['cta']])

@section('content')
<section class="section-tight"><div class="wrap"><div class="panel-forest center" style="padding:72px 32px">
  <p class="eyebrow eyebrow-dark">{{ $c['eyebrow'] }}</p>
  <h1 style="font-size:clamp(38px,5.4vw,64px);line-height:1.05;margin:18px auto 14px;max-width:880px">{{ $c['title'] }}</h1>
  <p class="lead" style="color:var(--muted-dark);max-width:640px;margin:0 auto 32px">{{ $c['lead'] }}</p>
  <form class="dsearch" action="{{ route('domains.search') }}" method="get" role="search" style="max-width:860px;margin:0 auto;background:#fff;padding:8px;border-radius:999px">
    <label for="q" class="sr-only">Domain name</label>
    <input id="q" name="q" type="text" placeholder="Search for your domain, e.g. myshop.in" autocomplete="off" required style="border:0;background:#fff">
    <button class="btn btn-lime" type="submit">Search</button>
  </form>
  <p style="margin-top:18px;font-size:14px;color:var(--muted-dark)">Already own a domain? <a href="{{ route('domains.transfer') }}" style="color:var(--lime)">Transfer it to {{ config('ambition.brand') }}</a></p>
</div></div></section>

<section class="section"><div class="wrap">
  <x-eh.section-head :eyebrow="$c['popular'][0]" :title="$c['popular'][1]" :lead="$c['popular'][2]" />
  <div class="grid grid-4">
    @foreach ($c['popular_tlds'] as $t)
      @continue(! $pricing->tld($t))
      <div class="card" style="display:flex;flex-direction:column;gap:6px">
        <b style="font-family:var(--display);font-size:30px;font-weight:600">.{{ $t }}</b>
        <p style="color:var(--ink)"><b style="font-size:22px"><x-tld-price :tld="$t" /></b> <span class="muted">first year</span></p>
        <p style="font-size:14px">Renews at <x-tld-price :tld="$t" action="renew" />/yr</p>
        <a class="btn btn-ghost" style="margin-top:10px;min-height:44px;padding:10px 18px" href="{{ route('domains.search', ['q' => 'yourname.'.$t]) }}">Search .{{ $t }}</a>
      </div>
    @endforeach
  </div>
  <p class="fineprint center">.ai domains are registered on request: <a href="{{ route('contact', ['subject' => '.ai domain']) }}">contact us</a>.</p>
</div></section>

<x-eh.feature-cards :eyebrow="$c['features'][0]" :title="$c['features'][1]" :cards="$c['features'][2]" />

<section class="section"><div class="wrap"><div class="panel split" style="align-items:center">
  <div>
    <p class="eyebrow">{{ $c['bundle'][0] }}</p>
    <h2 class="h-section">{{ $c['bundle'][1] }}</h2>
    <p class="lead">{{ $c['bundle'][2] }}</p>
    <div class="hero-ctas" style="margin-top:24px">
      <a class="btn btn-lime btn-arrow" href="{{ route('hosting.shared') }}#plans">Hosting from <x-price plan="shared-spark" cycle="monthly" /><span class="dot"><x-eh.icon name="arrow" stroke="#fff" :size="16" /></span></a>
      <a class="btn btn-outline" href="{{ route('hosting.cloud') }}#plans">See Turbo Cloud</a>
    </div>
  </div>
  <div class="status-list">
    @foreach ($c['bundle'][3] as [$k, $v, $lime])<div>{{ $k }} <span @class(['pill', 'lime' => $lime])>{{ $v }}</span></div>@endforeach
  </div>
</div></div></section>

<section class="section"><div class="wrap">
  <x-eh.section-head eyebrow="All extensions" title="Every extension we sell" lead="First-year, renewal and transfer prices per year, excluding GST." />
  <div class="table-wrap panel" style="padding:24px"><table class="otable">
    <thead><tr><th scope="col">Extension</th><th scope="col">Register</th><th scope="col">Renew</th><th scope="col">Transfer</th></tr></thead>
    <tbody>
      @foreach ($tlds as $t)
        <tr data-tld-row="{{ $t['tld'] }}"><td><b>.{{ $t['tld'] }}</b></td><td><x-tld-price :tld="$t['tld']" /></td><td><x-tld-price :tld="$t['tld']" action="renew" /></td><td><x-tld-price :tld="$t['tld']" action="transfer" /></td></tr>
      @endforeach
    </tbody>
  </table></div>
</div></section>

<x-eh.steps :eyebrow="$c['steps'][0]" :title="$c['steps'][1]" :steps="$c['steps'][2]" />
<x-eh.faq :title="$c['faq_title']" :items="$c['faq']" />
@endsection
