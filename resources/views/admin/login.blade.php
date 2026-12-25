{{--
    Staff sign-in on the admin path (config admin.path, changeable at Admin > Settings > Admin URL). Same EnergyHost layout
    and panel as the client login (auth/login). Clients cannot sign in here (LoginController::adminStore).
--}}
@extends('layouts.app', ['title' => 'Staff sign in', 'description' => 'Staff sign-in for the '.config('ambition.brand').' admin panel.', 'noindex' => true])

@section('content')
<x-eh.auth title="Log in to the admin panel" eyebrow="Staff area" :lead="'For '.config('ambition.brand').' team members. Use the email your admin set up for you.'">
  <form method="POST" action="{{ route('admin.login.store') }}" novalidate>
    @csrf
    <div class="form-grid" style="grid-template-columns:1fr">
      <x-eh.field name="email" label="Work email" type="email" autocomplete="username" required autofocus />
      <x-eh.field name="password" label="Password" type="password" autocomplete="current-password" required />
      <label class="check-row"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Keep me logged in on this device</label>
    </div>
    <button class="btn btn-lime btn-block" style="margin-top:22px" type="submit">Log in</button>
  </form>
  <x-slot:footer><a href="{{ route('password.request') }}">Forgot password?</a> · Not on the team? <a href="{{ route('login') }}">Go to the client login</a></x-slot:footer>
</x-eh.auth>
@endsection
