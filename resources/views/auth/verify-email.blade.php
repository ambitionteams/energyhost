@extends('layouts.app', ['title' => 'Verify your email', 'noindex' => true])

@section('content')
<x-eh.auth title="Verify your email" eyebrow="One last step">
  <p class="muted" style="margin:-6px 0 18px">Enter the 6-digit code we sent to <b style="color:var(--ink);word-break:break-all">{{ $user->email }}</b>. It works for {{ \App\Services\Auth\EmailCode::TTL_MINUTES }} minutes.</p>
  <form method="POST" action="{{ route('verify-email.check') }}" novalidate>
    @csrf
    <x-eh.field name="code" label="Verification code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" pattern="[0-9 ]*" required autofocus />
    <button class="btn btn-lime btn-block" style="margin-top:22px" type="submit">Verify and continue</button>
  </form>
  <form method="POST" action="{{ route('verify-email.resend') }}" style="margin-top:16px;text-align:center">
    @csrf
    <p class="muted" style="font-size:14px">Did not get it? Check spam, or <button class="linkbtn" type="submit" @disabled($wait > 0)>send a new code</button>@if ($wait > 0) in {{ $wait }} seconds @endif.</p>
  </form>
</x-eh.auth>
@endsection
