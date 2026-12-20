{{--
    Brand mark for the client area, admin and mails (white-label). With a logo URL in /admin/settings it shows that image;
    otherwise the EnergyHost bolt mark (components/eh/logo) plus the brand name.
--}}
@if (config('ambition.logo_url'))
    <img src="{{ config('ambition.logo_url') }}" alt="{{ config('ambition.brand') }}" {{ $attributes->class('h-8 w-auto max-w-[11rem] object-contain') }}>
@else
    <span {{ $attributes->class('flex items-center gap-2.5') }}>
        <x-eh.logo />
        <span class="whitespace-nowrap font-display text-lg font-bold tracking-tight text-ink sm:text-xl">{{ config('ambition.brand') }}</span>
    </span>
@endif
