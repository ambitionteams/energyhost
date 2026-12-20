{{-- White feature cards. $cards: [[icon, title, text], ...] --}}
@props(['eyebrow', 'title', 'cards'])
<section class="section"><div class="wrap">
  <x-eh.section-head :eyebrow="$eyebrow" :title="$title" />
  <div class="grid grid-3" style="margin-top:24px">
    @foreach ($cards as $c)
      <div class="card"><span class="icon-box"><x-eh.icon :name="$c[0]" :size="24" /></span><h3>{{ $c[1] }}</h3><p>{{ \App\Support\Copy::html($c[2]) }}</p></div>
    @endforeach
  </div>
</div></section>
