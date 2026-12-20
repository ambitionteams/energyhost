@extends('layouts.app', ['title' => 'Client login', 'description' => 'Log in to manage your hosting, domains, GST invoices and support tickets.', 'noindex' => true])

@section('content')
<x-eh.auth title="Log in to your account" eyebrow="Client area" lead="Manage your services, domains, invoices and support tickets.">
  <form method="POST" action="{{ route('login.store') }}" novalidate>
    @csrf
    <div class="form-grid" style="grid-template-columns:1fr">
      <x-eh.field name="email" label="Email" type="email" autocomplete="email" placeholder="you@example.com" required autofocus />
      <x-eh.field name="password" label="Password" type="password" autocomplete="current-password" required />
      <label class="check-row"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Keep me logged in on this device</label>
    </div>
    <button class="btn btn-lime btn-block" style="margin-top:22px" type="submit">Log in</button>
  </form>
  <x-slot:footer><a href="{{ route('password.request') }}">Forgot password?</a> · New here? <a href="{{ route('register') }}">Create an account</a></x-slot:footer>
</x-eh.auth>
@endsection
