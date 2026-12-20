{{-- Dark panel with icon tiles. $tiles: [[icon, title, text], ...] --}}
@props(['eyebrow', 'title', 'lead', 'tiles'])
<section class="section"><div class="wrap"><div class="panel-dark">
  <p class="eyebrow eyebrow-dark">{{ $eyebrow }}</p>
  <h2 class="h-section" style="max-width:760px">{{ $title }}</h2>
  <p class="lead" style="max-width:680px;margin-bottom:36px"><x-eh.text :value="$lead" /></p>
  <div class="tiles">
    @foreach ($tiles as $t)
      <div class="tile"><span class="ic"><x-eh.icon :name="$t[0]" /></span><b>{{ $t[1] }}</b><p><x-eh.text :value="$t[2]" /></p></div>
    @endforeach
  </div>
</div></div></section>
