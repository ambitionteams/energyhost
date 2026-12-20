@extends('layouts.app', ['title' => 'Choose a new password', 'noindex' => true])

@section('content')
<x-eh.auth title="Choose a new password" eyebrow="Password reset" lead="Use a password you do not use anywhere else.">
  <form method="POST" action="{{ route('password.update') }}" novalidate>
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div class="form-grid" style="grid-template-columns:1fr">
      <x-eh.field name="email" label="Email" type="email" :value="$email" autocomplete="email" required />
      <x-eh.field name="password" label="New password" type="password" autocomplete="new-password" hint="At least 10 characters with letters and numbers." required />
      <x-eh.field name="password_confirmation" label="Confirm new password" type="password" autocomplete="new-password" required />
    </div>
    <button class="btn btn-lime btn-block" style="margin-top:22px" type="submit">Save new password</button>
  </form>
  <x-slot:footer><a href="{{ route('login') }}">Back to login</a></x-slot:footer>
</x-eh.auth>
@endsection
