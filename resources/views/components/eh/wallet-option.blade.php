{{-- "Wallet" payment option (EnergyHost .radio-cards). Disabled, with a link to add funds, when the balance is short. --}}
@props(['canPay' => false, 'checked' => false, 'currency' => null])
@php $user = auth()->user(); @endphp
<label @unless ($canPay) style="cursor:not-allowed;border-style:dashed;background:var(--bg)" @endunless>
  <input type="radio" name="gateway" value="wallet" @checked($canPay && $checked) @disabled(! $canPay)>
  <span><b style="display:block">Wallet</b>
    <span class="muted" style="font-size:14px">Balance <x-money :amount="$user->wallet_balance" :currency="$user->wallet_currency ?? $currency ?? 'INR'" /></span>
    @unless ($canPay)<span class="muted" style="display:block;font-size:14px">Not enough balance. <a href="{{ route('dashboard.wallet') }}">Add funds</a></span>@endunless
  </span>
</label>
