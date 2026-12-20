{{--
    Name, contact and billing address, as a GST invoice needs them (BillingDetailsRequest validates).
    Indian addresses choose a GST state; elsewhere a free-text region. ui.js shows the right one ([data-country]).
--}}
@props(['user' => null])
@php
    $country = old('country', $user?->country ?? 'IN');
    $state = old('state', ($user?->country ?? 'IN') === 'IN' ? $user?->state : null);
    $region = old('region', ($user?->country ?? 'IN') !== 'IN' ? $user?->state : null);
@endphp
<div class="form-grid">
  <x-eh.field name="name" label="Full name" :value="$user?->name" autocomplete="name" required />
  <x-eh.field name="company" label="Company (optional)" :value="$user?->company" autocomplete="organization" />
  <x-eh.field name="phone" label="Mobile number" type="tel" :value="$user?->phone" autocomplete="tel" placeholder="+91 98765 43210" required />
  <x-eh.field name="country" label="Country" type="select" :options="config('countries')" :value="$country" autocomplete="country" data-country />
</div>
<div class="form-grid" style="grid-template-columns:1fr;margin-top:16px">
  <x-eh.field name="address_line1" label="Address" :value="$user?->address_line1" autocomplete="address-line1" placeholder="Building, street" required />
  <x-eh.field name="address_line2" label="Address line 2 (optional)" :value="$user?->address_line2" autocomplete="address-line2" placeholder="Area, landmark" />
</div>
<div class="form-grid" style="margin-top:16px">
  <x-eh.field name="city" label="City" :value="$user?->city" autocomplete="address-level2" required />
  <x-eh.field name="postcode" label="PIN / postal code" :value="$user?->postcode" autocomplete="postal-code" maxlength="12" required />
  <div class="field" data-for-country="IN" @if ($country !== 'IN') hidden @endif>
    <label for="f-state">State <span class="muted" style="font-weight:400">(decides CGST + SGST or IGST)</span></label>
    <select id="f-state" name="state" autocomplete="address-level1" @error('state') aria-invalid="true" @enderror @disabled($country !== 'IN')>
      <option value="">Choose your state</option>
      @foreach (config('billing.states') as $code => $label)<option value="{{ $code }}" @selected((string) $state === (string) $code)>{{ $label }}</option>@endforeach
    </select>
    @error('state')<span class="err">{{ $message }}</span>@enderror
  </div>
  <div data-for-country="other" @if ($country === 'IN') hidden @endif>
    <x-eh.field name="region" label="State / region" :value="$region" autocomplete="address-level1" :disabled="$country === 'IN'" />
  </div>
  <div data-for-country="IN" @if ($country !== 'IN') hidden @endif>
    <x-eh.field name="gstin" label="GSTIN (optional)" :value="$user?->gstin" placeholder="10ABCDE1234F1Z5" maxlength="15" autocapitalize="characters"
                hint="Add it to claim input tax credit. It must match the state above." :disabled="$country !== 'IN'" />
  </div>
</div>
