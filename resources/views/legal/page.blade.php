@php
    $docs = config('energyhost.legal.docs');
    [$docTitle, $sections] = $docs[$doc];
    $vars = [':email' => config('ambition.contact.support_email'), ':brand' => config('ambition.brand'), ':abuse' => config('ambition.contact.abuse_email')];
    $routes = ['terms' => 'legal.terms', 'privacy' => 'legal.privacy', 'refund' => 'legal.refund', 'aup' => 'legal.aup'];
@endphp
@extends('layouts.app', ['title' => $docTitle, 'description' => $docTitle.' for '.config('ambition.brand').' services.'])

@section('content')
<section class="section-tight"><div class="wrap" style="max-width:860px">
  <div class="panel" style="margin-top:24px">
    <p class="eyebrow">Legal</p>
    <h1 style="font-size:clamp(32px,4vw,46px);margin:16px 0 6px">{{ $docTitle }}</h1>
    <p class="muted">Last updated {{ config('energyhost.legal.updated') }}</p>
    <nav class="acct-nav" aria-label="Legal documents" style="margin-top:18px">
      @foreach ($docs as $key => [$t])<a href="{{ route($routes[$key]) }}" @if ($key === $doc) aria-current="page" @endif>{{ $t }}</a>@endforeach
    </nav>
    @foreach ($sections as [$h, $txt])
      <h2 style="font-size:21px;margin:28px 0 8px;letter-spacing:-.01em">{{ $h }}</h2>
      <p style="line-height:1.7;color:#3D4642">{{ strtr($txt, $vars) }}</p>
    @endforeach
    <p style="margin-top:28px" class="muted">{{ config('ambition.legal_name') }}, {{ config('ambition.address') }}. Questions: <a href="mailto:{{ config('ambition.contact.support_email') }}">{{ config('ambition.contact.support_email') }}</a></p>
  </div>
</div></section>
@endsection
