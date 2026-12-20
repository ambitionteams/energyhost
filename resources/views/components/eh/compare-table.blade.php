{{--
    Comparison table. The price and renewal rows come from PricingService (live, follow the currency switcher);
    $rows holds the spec rows: [label => [v1, v2, v3]]. $hl = index of the highlighted column.
--}}
@props(['title', 'plans', 'rows', 'note' => '', 'hl' => 1, 'prices' => true])
@php
    $pricing = app(\App\Services\Pricing\PricingService::class);
    $cols = array_values(array_filter(array_map(fn ($s) => $pricing->plan($s) ? $s : null, $plans)));
@endphp
<section class="section"><div class="wrap">
  <h2 class="h-section center" style="margin-bottom:24px">{{ $title }}</h2>
  <div class="table-wrap"><table class="compare">
    <thead><tr><th scope="col">Feature</th>
      @foreach ($cols as $i => $slug)<th scope="col" @class(['hl' => $i === $hl])>{{ $pricing->plan($slug)['name'] }}</th>@endforeach
    </tr></thead>
    <tbody>
      @if ($prices)
        <tr><th scope="row">Price per month</th>@foreach ($cols as $i => $slug)<td @class(['hl' => $i === $hl])><x-price :plan="$slug" cycle="monthly" /></td>@endforeach</tr>
        <tr><th scope="row">Renewal per month</th>@foreach ($cols as $i => $slug)<td @class(['hl' => $i === $hl])><x-price :plan="$slug" cycle="monthly" field="renewal_per_unit" /></td>@endforeach</tr>
      @endif
      @foreach ($rows as $label => $vals)
        <tr><th scope="row">{{ $label }}</th>@foreach ($vals as $i => $v)<td @class(['hl' => $i === $hl])>{{ $v }}</td>@endforeach</tr>
      @endforeach
    </tbody>
  </table></div>
  @if ($note)<p class="fineprint center">{{ \App\Support\Copy::html($note) }}</p>@endif
</div></section>
