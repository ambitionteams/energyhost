{{-- $band: [kicker, title, text, label, route name or #anchor] --}}
@props(['band'])
@php [$kicker, $title, $text, $label, $target] = $band; @endphp
<section class="section"><div class="wrap"><div class="panel-forest band" style="padding:44px 48px">
  <div>
    <p class="kicker">{{ $kicker }}</p>
    <h2 style="margin:12px 0 10px">{{ $title }}</h2>
    <p style="color:var(--muted-dark);font-size:17px;line-height:1.55">{{ \App\Support\Copy::html($text) }}</p>
  </div>
  <a class="btn btn-lime btn-arrow" href="{{ str_starts_with($target, '#') ? $target : route($target) }}">{{ $label }}<span class="dot"><x-eh.icon name="arrow" stroke="#fff" :size="16" /></span></a>
</div></div></section>
