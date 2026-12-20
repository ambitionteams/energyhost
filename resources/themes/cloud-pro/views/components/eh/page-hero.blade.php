{{-- Cloud Pro: centred text hero. --}}
@props(['eyebrow' => null, 'title', 'lead' => null])
<section class="section-tight hero-light" data-theme="cloud-pro"><div class="wrap"><div class="panel" style="padding:48px;text-align:center">
  @if ($eyebrow)<p class="eyebrow">{{ $eyebrow }}</p>@endif
  <h1 class="h-section" style="font-size:clamp(34px,4.6vw,56px);line-height:1.05;max-width:820px;margin:0 auto"><x-eh.text :value="$title" /></h1>
  @if ($lead)<p class="lead" style="max-width:680px;margin:14px auto 0"><x-eh.text :value="$lead" /></p>@endif
  {{ $slot }}
</div></div></section>
