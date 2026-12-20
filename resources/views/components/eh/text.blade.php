{{-- Renders a copy string from config: {price:slug} / {tld:com} tokens become live prices, **x** becomes bold.
     as = html (tokens as live, currency-aware spans) | text (plain, formatted prices) | bold (only **x**).
     Views call this for config copy with {price:..}/{tld:..} tokens. --}}
@props(['value' => '', 'as' => 'html'])
{{ match ($as) { 'text' => \App\Support\Copy::text((string) $value), 'bold' => \App\Support\Copy::bold((string) $value), default => \App\Support\Copy::html((string) $value) } }}
