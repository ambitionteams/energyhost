@props(['eyebrow', 'title', 'lead' => ''])
<div class="center">
  <p class="eyebrow">{{ \App\Support\Copy::text($eyebrow) }}</p>
  <h2 class="h-section">{{ \App\Support\Copy::html($title) }}</h2>
  @if ($lead)<p class="lead" style="max-width:680px;margin:0 auto 32px">{{ \App\Support\Copy::html($lead) }}</p>@endif
</div>
