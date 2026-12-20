{{-- Renders a copy string from config: {price:slug} / {tld:com} tokens become live prices, **x** becomes bold.
     as = html (tokens as live, currency-aware spans) | text (plain, formatted prices) | bold (only **x**).
     Themes call this instead of App\Support\Copy (static calls are not allowed in uploaded themes). --}}
@props(['value' => '', 'as' => 'html'])
{{ match ($as) { 'text' => \App\Support\Copy::text((string) $value), 'bold' => \App\Support\Copy::bold((string) $value), default => \App\Support\Copy::html((string) $value) } }}
