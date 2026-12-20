{{-- Auth / standalone screen (original EnergyHost login.php layout): a narrow white panel with eyebrow, heading, flash, form, footer. --}}
@props(['title', 'eyebrow' => null, 'lead' => null, 'wide' => false])
<section class="section-tight"><div class="wrap auth-wrap" @if ($wide) style="max-width:760px" @endif>
  <div class="panel" style="margin-top:24px">
    @if ($eyebrow)<p class="eyebrow">{{ $eyebrow }}</p>@endif
    <h1 class="auth-h">{{ $title }}</h1>
    @if ($lead)<p class="muted" style="margin:-6px 0 18px">{{ $lead }}</p>@endif
    <x-eh.flash />
    {{ $slot }}
    @isset($footer)<p class="muted" style="margin-top:16px;font-size:14px;text-align:center">{{ $footer }}</p>@endisset
  </div>
</div></section>
