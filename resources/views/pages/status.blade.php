@php
    $status = config('ambition.status');
    $labels = ['operational' => ['ok', 'Operational'], 'degraded' => ['unk', 'Degraded'], 'maintenance' => ['unk', 'Maintenance'], 'outage' => ['no', 'Outage']];
    $allOk = collect($status['services'])->every(fn ($s) => $s === 'operational');
@endphp
@extends('layouts.app', ['title' => 'Service status', 'description' => 'Live status of '.config('ambition.brand').' hosting, VPS, email, DNS and billing.'])

@section('content')
<section class="section-tight"><div class="wrap" style="max-width:960px">
  <div class="panel" style="margin-top:24px">
    <p class="eyebrow">Service status</p>
    <h1 style="font-size:clamp(32px,4vw,46px);margin:16px 0 8px">{{ $allOk ? 'All systems running' : 'Some services need attention' }}</h1>
    <p class="lead">Uptime over the last 30 days: <b>{{ $status['uptime_30d'] }}</b>. Something wrong on your side? <a href="{{ route('contact') }}">Tell us</a>.</p>
    <div style="margin-top:24px">
      @foreach ($status['services'] as $name => $state)
        @php [$cls, $txt] = $labels[$state] ?? ['unk', ucfirst($state)]; @endphp
        <div class="svc"><b>{{ $name }}</b><span class="status {{ $cls }}">{{ $txt }}</span></div>
      @endforeach
    </div>
  </div>
</div></section>
@endsection
