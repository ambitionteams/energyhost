{{--
    Billing toggle + plan cards (original EnergyHost render_plans()). Every price comes from PricingService and follows
    the currency switcher; the toggle switches the scope's cycle (monthly / annually). "Choose" posts to the cart.
    group: catalogue group (shared | cloud | vps | agent); plans: optional list of slugs (e.g. the n8n agent plans);
    badges: [slug => text]; setup: setup-time line.
--}}
@props(['group' => null, 'plans' => null, 'badges' => [], 'setup' => 'Instant after payment'])
@php
    use App\Support\Copy;
    $pricing = app(\App\Services\Pricing\PricingService::class);
    $list = $plans !== null
        ? array_values(array_filter(array_map(fn ($s) => $pricing->plan($s), $plans)))
        : array_values($pricing->plans($group));
    $strips = ['var(--mint)', 'var(--lime)', 'var(--lavender)'];
    $cycles = $list ? $pricing->cycles($list[0]['slug']) : [];
    $start = in_array('monthly', $cycles, true) ? 'monthly' : ($cycles[0] ?? 'monthly');
    $cycleWords = ['monthly' => 'monthly', 'quarterly' => 'quarterly', 'semiannually' => 'every 6 months', 'annually' => 'yearly', 'biennially' => 'every 2 years', 'triennially' => 'every 3 years'];
    $words = array_intersect_key($cycleWords, array_flip($cycles));
@endphp
<div data-cycle-scope data-cycle="{{ $start }}">
  @if (count($cycles) > 1)
  <div class="center">
    <div class="billing-toggle" role="group" aria-label="Billing period" data-billing>
      @foreach ($cycles as $c)
        <button type="button" data-cycle="{{ $c }}" aria-pressed="{{ $c === $start ? 'true' : 'false' }}">{{ $c === 'annually' ? 'Yearly' : \App\Enums\BillingCycle::from($c)->label() }}</button>
      @endforeach
    </div>
  </div>
  @endif
  <div class="plans">
  @foreach ($list as $i => $p)
    @php
        $slug = $p['slug'];
        $f = (bool) $p['featured'];
        $chk = $f ? 'var(--lime)' : '#2E7D5B';
        $badge = $badges[$slug] ?? $badges[\Illuminate\Support\Str::afterLast($slug, '-')] ?? '';
    @endphp
    <article @class(['plan', 'featured' => $f]) id="plan-{{ $slug }}">
      <div class="strip" style="background:{{ $strips[$i % 3] }}"></div>
      <div class="body">
        <div class="top">
          <h3>{{ $p['name'] }}</h3>
          @if ($badge)<span class="badge">{{ Copy::text($badge) }}</span>@endif
        </div>
        <p class="desc">{{ $p['tagline'] }}</p>
        <div class="price">
          <p><b><x-price :plan="$slug" all-cycles /></b> <span>/month</span></p>
          <p class="billed">Billed <x-price :plan="$slug" field="price" all-cycles /> <span data-cycle-text='@json($words)'>{{ $words[$start] ?? '' }}</span></p>
          <p class="billed"><span data-currency-show="INR">+ GST · </span>Renews at <x-price :plan="$slug" field="renewal_per_unit" all-cycles />/mo · {{ $setup }}</p>
        </div>
        <form method="POST" action="{{ route('cart.add') }}">
          @csrf
          <input type="hidden" name="type" value="plan">
          <input type="hidden" name="slug" value="{{ $slug }}">
          <input type="hidden" name="cycle" value="{{ $start }}">
          <button type="submit" @class(['btn btn-block', 'btn-lime' => $f, 'btn-ghost' => ! $f])>Choose {{ \Illuminate\Support\Str::afterLast($p['name'], ' ') }}</button>
        </form>
        <ul>
          @foreach ($p['features'] ?? [] as $feat)
            <li><x-eh.icon name="check" :stroke="$chk" :size="18" /><span>{{ Copy::bold($feat) }}</span></li>
          @endforeach
        </ul>
      </div>
    </article>
  @endforeach
  </div>
</div>
