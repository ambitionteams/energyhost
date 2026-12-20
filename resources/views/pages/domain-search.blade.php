@php
    $pricing = app(\App\Services\Pricing\PricingService::class);
    $back = request()->getRequestUri();
    $statusPill = function (array $r) {
        if ($r['manual']) return ['unk', 'On request'];
        return match ($r['status']) {
            'available' => ['ok', 'Available'],
            'registered' => ['no', 'Taken'],
            'unsupported' => ['unk', 'Not sold online'],
            default => ['unk', 'Could not check'],
        };
    };
@endphp
@extends('layouts.app', [
    'title' => ($exact ? $exact.' — ' : '').'Domain search',
    'description' => 'Check domain availability and prices, with the renewal price shown before you pay.',
    'active' => 'domains',
    'noindex' => true,
    'cta' => ['Name found? Put a website on it.', route('hosting.shared').'#plans', 'See hosting plans'],
])

@section('content')
<section class="section-tight"><div class="wrap"><div class="panel" style="padding:24px 28px">
  <form class="dsearch" action="{{ route('domains.search') }}" method="get" role="search">
    <label for="q" class="sr-only">Domain name</label>
    <input id="q" name="q" type="text" value="{{ $q }}" placeholder="Search for your domain" required>
    <button class="btn btn-dark" type="submit">Search</button>
  </form>
</div></div></section>

<section class="section-tight"><div class="wrap">
@if ($invalid)
  <div class="alert">That does not look like a domain we can register. Use letters, numbers and hyphens with an extension we sell, for example <b>myshop.in</b>.</div>
@elseif ($exact)
  @php $r = $results[$exact]; [$cls, $txt] = $statusPill($r); @endphp
  <div class="result-layout">
    <div class="result-main">
      <div class="exact {{ $r['status'] === 'available' ? 'ok' : ($r['status'] === 'registered' ? 'no' : '') }}">
        <div style="display:flex;flex-wrap:wrap;gap:16px;align-items:center;justify-content:space-between">
          <div>
            <span class="status {{ $cls }}">{{ $txt }}</span>
            <p class="name" style="margin-top:10px">{{ $exact }}</p>
            @if ($r['status'] === 'registered')<p class="muted" style="margin-top:6px">This name is already registered. Try one of the options below.</p>@endif
          </div>
          <div style="display:flex;align-items:center;gap:18px;flex-wrap:wrap">
            @if ($r['price'] !== null && $r['status'] === 'available' && ! $r['manual'])
              <div style="text-align:right"><b style="font-size:28px;font-family:var(--display)"><x-tld-price :tld="$r['tld']" /></b><span class="muted">/yr</span><br><small class="muted">Renews at <x-tld-price :tld="$r['tld']" action="renew" />/yr</small></div>
            @endif
            @include('pages.partials.domain-action', ['d' => $exact, 'r' => $r, 'big' => true])
          </div>
        </div>
      </div>

      <h2 style="font-size:22px;margin-top:12px">More extensions for “{{ $label }}”</h2>
      <div class="dlist">
        @foreach ($results as $d => $rr)
          @continue($d === $exact)
          @php [$cls, $txt] = $statusPill($rr); @endphp
          <div class="drow">
            <span class="dn">{{ $d }}</span>
            <span class="status {{ $cls }}">{{ $txt }}</span>
            <span class="pr">@if ($rr['price'] !== null && $rr['status'] === 'available' && ! $rr['manual'])<b><x-tld-price :tld="$rr['tld']" /></b>/yr<small>Renews <x-tld-price :tld="$rr['tld']" action="renew" /></small>@endif</span>
            @include('pages.partials.domain-action', ['d' => $d, 'r' => $rr, 'big' => false])
          </div>
        @endforeach
      </div>
      <p class="fineprint">Availability is checked live and confirmed with the registry at registration. Prices are per year, excluding GST.</p>
    </div>

    <aside class="result-side">
      <div class="mini-cart">
        <h3>Your cart</h3>
        @if (! $cartLines)
          <p class="muted" style="margin:12px 0">No items yet. Add a domain to get started.</p>
        @else
          <ul>@foreach ($cartLines as $l)<li><span>{{ $l['type'] === 'domain' ? $l['domain'] : $pricing->plan($l['slug'])['name'] ?? $l['slug'] }}</span><b><x-money :amount="$l['amount']" :currency="$pricing->currency()" /></b></li>@endforeach</ul>
          <a class="btn btn-lime btn-block" href="{{ route('cart.index') }}">Checkout</a>
        @endif
      </div>
      <div class="mini-cart" style="margin-top:14px;background:var(--forest);color:var(--bg)">
        <h3>Need a website too?</h3>
        <p style="color:var(--muted-dark);margin:8px 0 14px;font-size:14px">Shared hosting from <x-price plan="shared-spark" cycle="monthly" />/month, renews at the same price.</p>
        <a class="btn btn-lime btn-block" href="{{ route('hosting.shared') }}#plans">Add hosting</a>
      </div>
    </aside>
  </div>
@else
  <div class="panel center" style="padding:48px"><h2>Search for a domain</h2><p class="lead" style="margin-top:10px">Type a name above to check availability and prices.</p></div>
@endif
</div></section>
@endsection
