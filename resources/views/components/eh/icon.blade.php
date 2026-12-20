{{-- EnergyHost line icons (ported from the original design). <x-eh.icon name="check" stroke="#2E7D5B" :size="18" /> --}}
@props(['name', 'stroke' => '#0F1A16', 'size' => 20])
@php
    $paths = [
        'check' => '<path d="M5 12l5 5 9-10"/>',
        'arrow' => '<path d="M7 17 17 7M9 7h8v8"/>',
        'lock' => '<rect x="5" y="10" width="14" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
        'bolt' => '<path d="M13 3 5 14h6l-1 7 8-11h-6z"/>',
        'panel' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M8 14h3"/>',
        'wp' => '<circle cx="12" cy="12" r="9"/><path d="M8 9l2 7 2-5 2 5 2-7"/>',
        'shield' => '<path d="M12 3 5 6v6c0 4 3 7 7 9 4-2 7-5 7-9V6z"/>',
        'chat' => '<path d="M4 6h16v10H8l-4 4z"/>',
        'cal' => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M9 3v4M15 3v4"/>',
        'right' => '<path d="M4 12h16M14 6l6 6-6 6"/>',
        'grid' => '<rect x="3" y="3" width="8" height="8" rx="1"/><rect x="13" y="3" width="8" height="8" rx="1"/><rect x="3" y="13" width="8" height="8" rx="1"/><rect x="13" y="13" width="8" height="8" rx="1"/>',
        'code' => '<path d="M8 7 3 12l5 5M16 7l5 5-5 5"/>',
        'backup' => '<path d="M4 12a8 8 0 1 0 3-6.2"/><path d="M4 4v4h4"/>',
        'pulse' => '<path d="M3 12h4l3-8 4 16 3-8h4"/>',
        'server' => '<rect x="3" y="4" width="18" height="7" rx="2"/><rect x="3" y="13" width="18" height="7" rx="2"/><path d="M7 8h.01M7 17h.01"/>',
        'terminal' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="m7 9 3 3-3 3M13 15h4"/>',
        'robot' => '<rect x="5" y="8" width="14" height="11" rx="3"/><path d="M12 4v4M9 13h.01M15 13h.01M9 16h6"/>',
        'flow' => '<circle cx="6" cy="6" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="12" cy="18" r="2.5"/><path d="M8 7.5 11 16M16 7.5 13 16M8.5 6h7"/>',
        'key' => '<circle cx="8" cy="15" r="4"/><path d="m11 12 9-9M17 6l3 3"/>',
        'cart' => '<path d="M3 4h2l2.4 11h11l2-8H6.2"/><circle cx="9" cy="19" r="1.5"/><circle cx="17" cy="19" r="1.5"/>',
        'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3.5 3 14.5 0 18M12 3c-3 3.5-3 14.5 0 18"/>',
        'transfer' => '<path d="M4 8h14l-3-3M20 16H6l3 3"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'dns' => '<path d="M4 6h16M4 12h16M4 18h10"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    ];
@endphp
<svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="{{ $stroke }}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes }}>{!! $paths[$name] ?? '' !!}</svg>
