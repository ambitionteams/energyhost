{{--
    Cloud Pro hero: centred headline over the photo, chips beside it. Same data contract as components/eh/hero.
    $hero: eyebrow, title, lead, cta_label, cta_href | cta_route (+cta_anchor), cta2_label, cta2_href | cta2_route, sub,
           points[], img (file in public/assets/img), alt, pos, flip, chips[[text, icon, css, lime]]
--}}
@props(['hero'])
<section class="section-tight hero-light" data-theme="cloud-pro"><div class="wrap"><div class="panel hero" style="grid-template-columns:1fr;text-align:center">
  <div class="hero-copy">
    <p class="eyebrow"><x-eh.text :value="$hero['eyebrow']" as="text" /></p>
    <h1><x-eh.text :value="$hero['title']" /></h1>
    <p class="lead"><x-eh.text :value="$hero['lead']" /></p>
    <div class="hero-ctas" style="justify-content:center">
      <a class="btn btn-lime btn-arrow" href="{{ isset($hero['cta_route']) ? route($hero['cta_route']).(isset($hero['cta_anchor']) ? '#'.$hero['cta_anchor'] : '') : ($hero['cta_href'] ?? '#') }}">{{ $hero['cta_label'] }}<span class="dot"><x-eh.icon name="arrow" stroke="#fff" :size="18" /></span></a>
      @if (! empty($hero['cta2_label']))<a class="btn btn-outline" href="{{ isset($hero['cta2_route']) ? route($hero['cta2_route']).(isset($hero['cta2_anchor']) ? '#'.$hero['cta2_anchor'] : '') : ($hero['cta2_href'] ?? '#') }}">{{ $hero['cta2_label'] }}</a>@endif
      @if (! empty($hero['sub']))<span class="muted" style="font-size:14px"><x-eh.text :value="$hero['sub']" /></span>@endif
    </div>
    @if (! empty($hero['points']))
    <div class="hero-points" style="justify-content:center">
      @foreach ($hero['points'] as $pt)<span><x-eh.icon name="check" stroke="#2E7D5B" />{{ $pt }}</span>@endforeach
    </div>
    @endif
  </div>
  <div class="hero-visual" style="max-width:760px;margin:0 auto;width:100%">
    <div class="blob" aria-hidden="true"></div>
    <img src="{{ asset('assets/img/'.$hero['img']) }}" alt="{{ $hero['alt'] }}" width="1400" height="933" fetchpriority="high" style="object-position:{{ $hero['pos'] ?? 'center' }}">
    @foreach ($hero['chips'] ?? [] as $c)
      <div class="chip" style="{{ $c[2] }}"><i class="{{ ! empty($c[3]) ? 'lime' : '' }}"><x-eh.icon :name="$c[1]" :stroke="! empty($c[3]) ? '#0F1A16' : '#1F5C43'" :size="16" /></i><x-eh.text :value="$c[0]" /></div>
    @endforeach
  </div>
</div></div></section>
