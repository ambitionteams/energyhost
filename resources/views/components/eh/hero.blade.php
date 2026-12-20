{{--
    Hero with a person photo on a lime blob + floating chips (original EnergyHost hero()).
    $hero: eyebrow, title, lead, cta_label, cta_href | cta_route (+cta_anchor), cta2_label, cta2_href | cta2_route, sub,
           points[], img (file in public/assets/img), alt, pos, flip, chips[[text, icon, css, lime]]
--}}
@props(['hero'])
@php
    use App\Support\Copy;
    $href = fn (string $k) => isset($hero[$k.'_route'])
        ? route($hero[$k.'_route']).(isset($hero[$k.'_anchor']) ? '#'.$hero[$k.'_anchor'] : '')
        : ($hero[$k.'_href'] ?? '#');
@endphp
<section class="section-tight"><div class="wrap"><div class="panel hero">
  <div class="hero-copy">
    <p class="eyebrow">{{ Copy::text($hero['eyebrow']) }}</p>
    <h1>{{ Copy::html($hero['title']) }}</h1>
    <p class="lead">{{ Copy::html($hero['lead']) }}</p>
    <div class="hero-ctas">
      <a class="btn btn-lime btn-arrow" href="{{ $href('cta') }}">{{ $hero['cta_label'] }}<span class="dot"><x-eh.icon name="arrow" stroke="#fff" :size="18" /></span></a>
      @if (! empty($hero['cta2_label']))<a class="btn btn-outline" href="{{ $href('cta2') }}">{{ $hero['cta2_label'] }}</a>@endif
      @if (! empty($hero['sub']))<span class="muted" style="font-size:14px">{{ Copy::html($hero['sub']) }}</span>@endif
    </div>
    @if (! empty($hero['points']))
    <div class="hero-points">
      @foreach ($hero['points'] as $pt)<span><x-eh.icon name="check" stroke="#2E7D5B" />{{ $pt }}</span>@endforeach
    </div>
    @endif
  </div>
  <div class="hero-visual{{ ! empty($hero['flip']) ? ' flip' : '' }}">
    <div class="blob" aria-hidden="true"></div>
    <img src="{{ asset('assets/img/'.$hero['img']) }}" alt="{{ $hero['alt'] }}" width="1400" height="933" fetchpriority="high" style="object-position:{{ $hero['pos'] ?? 'center' }}">
    @foreach ($hero['chips'] ?? [] as $c)
      <div class="chip" style="{{ $c[2] }}"><i class="{{ ! empty($c[3]) ? 'lime' : '' }}"><x-eh.icon :name="$c[1]" :stroke="! empty($c[3]) ? '#0F1A16' : '#1F5C43'" :size="16" /></i>{{ Copy::html($c[0]) }}</div>
    @endforeach
  </div>
</div></div></section>
