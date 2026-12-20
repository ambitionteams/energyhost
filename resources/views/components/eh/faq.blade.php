{{-- FAQ accordion + FAQPage JSON-LD. $items: [[question, answer], ...] (copy tokens allowed). --}}
@props(['title', 'items'])
@php
    use App\Support\Copy;
    $qa = array_map(fn ($i) => [Copy::text($i[0]), Copy::text($i[1])], $items);
@endphp
<section class="section"><div class="wrap faq">
  <h2 class="h-section center" style="margin-bottom:24px">{{ $title }}</h2>
  <div class="box">
    @foreach ($items as $i => $item)
      <details @if ($i === 0) open @endif><summary>{{ Copy::html($item[0]) }}</summary><p>{{ Copy::html($item[1]) }}</p></details>
    @endforeach
  </div>
</div>
<script type="application/ld+json">{!! \App\Support\JsonLd::encode(['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($q) => ['@type' => 'Question', 'name' => $q[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q[1]]], $qa)]) !!}</script>
</section>
