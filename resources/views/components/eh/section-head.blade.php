@props(['eyebrow', 'title', 'lead' => ''])
<div class="center">
  <p class="eyebrow"><x-eh.text :value="$eyebrow" as="text" /></p>
  <h2 class="h-section"><x-eh.text :value="$title" /></h2>
  @if ($lead)<p class="lead" style="max-width:680px;margin:0 auto 32px"><x-eh.text :value="$lead" /></p>@endif
</div>
