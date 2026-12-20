@props(['eyebrow', 'title', 'steps'])
<section class="section"><div class="wrap">
  <x-eh.section-head :eyebrow="$eyebrow" :title="$title" />
  <div class="grid grid-3" style="margin-top:24px">
    @foreach ($steps as $i => $s)
      <div class="card"><span class="step-no">{{ $i + 1 }}</span><h3>{{ $s[0] }}</h3><p>{{ \App\Support\Copy::html($s[1]) }}</p></div>
    @endforeach
  </div>
</div></section>
