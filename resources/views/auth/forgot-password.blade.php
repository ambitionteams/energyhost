@extends('layouts.app', ['title' => 'Reset your password', 'description' => 'Get a link to reset your '.config('ambition.brand').' client area password.', 'noindex' => true])

@section('content')
<x-eh.auth title="Forgot your password?" eyebrow="Password reset" lead="Enter the email you signed up with and we will send you a link to choose a new one.">
  <form method="POST" action="{{ route('password.email') }}" novalidate>
    @csrf
    <x-eh.field name="email" label="Email" type="email" autocomplete="email" placeholder="you@example.com" required autofocus />
    <button class="btn btn-lime btn-block" style="margin-top:22px" type="submit">Email me a reset link</button>
  </form>
  <x-slot:footer>Remembered it? <a href="{{ route('login') }}">Back to login</a></x-slot:footer>
</x-eh.auth>
@endsection
