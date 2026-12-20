@extends('layouts.app', ['title' => 'Create your account', 'description' => 'Create your '.config('ambition.brand').' account to order hosting and domains, pay by UPI or card and download GST invoices.', 'noindex' => true])

@php
    $dial = config('dial_codes');
    $countries = config('countries');
    $phoneCountry = old('phone_country', 'IN');
    $type = old('account_type', 'personal');
@endphp

@section('content')
<x-eh.auth title="Create your account" eyebrow="Sign up" lead="We will email you a 6-digit code to verify your address before checkout." wide>
  <form method="POST" action="{{ route('register.store') }}" novalidate>
    @csrf
    <fieldset style="border:0;padding:0;margin:0 0 16px">
      <legend style="font-weight:600;font-size:14px;margin-bottom:8px">Account type</legend>
      <div class="radio-cards">
        <label><input type="radio" name="account_type" value="personal" @checked($type === 'personal')><span><b style="display:block">Personal</b><span class="muted" style="font-size:14px">For yourself</span></span></label>
        <label><input type="radio" name="account_type" value="business" @checked($type === 'business')><span><b style="display:block">Business</b><span class="muted" style="font-size:14px">For a company, with GST / VAT / Tax ID</span></span></label>
      </div>
      @error('account_type')<span class="err" style="color:#8A2E1A;font-size:13px">{{ $message }}</span>@enderror
    </fieldset>

    <div id="biz-fields" class="form-grid" style="margin-bottom:16px" @if ($type !== 'business') hidden @endif>
      <x-eh.field name="company" label="Company name" autocomplete="organization" data-biz-required />
      <x-eh.field name="tax_id" label="GSTIN / VAT / Tax ID (optional)" autocomplete="off" data-upper hint="GSTIN for Indian businesses, printed on your GST invoices." />
    </div>

    <div class="form-grid">
      <x-eh.field name="name" label="Your name" autocomplete="name" required />
      <x-eh.field name="email" label="Email address" type="email" autocomplete="email" required />
    </div>

    <div class="field" style="margin-top:16px">
      <label for="f-phone">Phone number</label>
      <div style="display:grid;grid-template-columns:minmax(0,170px) minmax(0,1fr);gap:8px">
        <label for="f-phone-country" class="sr-only">Country code</label>
        <select id="f-phone-country" name="phone_country" autocomplete="tel-country-code" @error('phone_country') aria-invalid="true" @enderror>
          @foreach ($dial as $iso => $code)<option value="{{ $iso }}" @selected($phoneCountry === $iso)>{{ $code }} {{ $countries[$iso] ?? $iso }}</option>@endforeach
          <option value="OTHER" @selected($phoneCountry === 'OTHER')>Other (type +code)</option>
        </select>
        <input id="f-phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel-national" inputmode="tel" placeholder="98765 43210" required @error('phone') aria-invalid="true" @enderror>
      </div>
      @error('phone')<span class="err">{{ $message }}</span>@else<small>Used for service and billing contact only. We do not send SMS codes.</small>@enderror
      @error('phone_country')<span class="err">{{ $message }}</span>@enderror
    </div>

    <div class="form-grid" style="margin-top:16px">
      <x-eh.field name="password" label="Create a password" type="password" autocomplete="new-password" hint="8+ characters, letters and numbers." required />
      <x-eh.field name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" required />
    </div>

    <button class="btn btn-lime btn-block" style="margin-top:22px" type="submit">Create account</button>
    <p class="muted" style="margin-top:12px;font-size:13px;text-align:center">By creating an account you agree to our <a href="{{ route('legal.terms') }}">Terms</a> and <a href="{{ route('legal.privacy') }}">Privacy Policy</a>.</p>
  </form>
  <x-slot:footer>Already have an account? <a href="{{ route('login') }}">Log in</a></x-slot:footer>
</x-eh.auth>
@endsection
