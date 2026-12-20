{{-- Simple text hero for pages without a photo (domains, contact, legal, account pages). --}}
@props(['eyebrow' => null, 'title', 'lead' => null])
<section class="section-tight"><div class="wrap"><div class="panel" style="padding:48px">
  @if ($eyebrow)<p class="eyebrow">{{ $eyebrow }}</p>@endif
  <h1 class="h-section" style="font-size:clamp(34px,4.6vw,56px);line-height:1.05;max-width:820px">{{ \App\Support\Copy::html($title) }}</h1>
  @if ($lead)<p class="lead" style="max-width:680px;margin-top:14px">{{ \App\Support\Copy::html($lead) }}</p>@endif
  {{ $slot }}
</div></div></section>
