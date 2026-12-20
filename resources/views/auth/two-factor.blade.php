@extends('layouts.app', ['title' => 'Two-factor sign-in', 'description' => 'Enter the code from your authenticator app to finish signing in.', 'noindex' => true])

@section('content')
<x-eh.auth title="Enter your sign-in code" eyebrow="Two-factor sign-in" :lead="'Open your authenticator app and type the 6-digit code for '.config('ambition.brand').'. Lost your phone? Use one of your recovery codes instead.'">
  <form method="POST" action="{{ route('two-factor.verify') }}" novalidate>
    @csrf
    <x-eh.field name="code" label="Code" inputmode="text" autocomplete="one-time-code" maxlength="20" required autofocus hint="6 digits, or a recovery code like abcde-12345." style="text-align:center" />
    <button class="btn btn-lime btn-block" style="margin-top:22px" type="submit">Verify and log in</button>
  </form>
  <x-slot:footer><a href="{{ route('login') }}">Start again</a></x-slot:footer>
</x-eh.auth>
@endsection
