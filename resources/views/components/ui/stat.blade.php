{{--
    KPI tile: label, big value, optional delta and hint, icon chip. Renders as a link when `href` is set.
    tone (icon chip): cobalt | indigo | emerald | amber | danger. trend: up | down | flat (colours the delta; `good`
    flips meaning, e.g. a falling overdue count is good). Slot overrides `value` (use for <x-money>).
    <x-ui.stat label="Active clients" :value="$counts['clients']" icon="users" delta="+12" trend="up" hint="this month" :href="route('admin.clients')" />
--}}
@props(['label', 'value' => null, 'icon' => null, 'tone' => 'cobalt', 'delta' => null, 'trend' => 'flat', 'good' => null, 'hint' => null, 'href' => null])
@php
    // Lime icon box as on the site; amber and danger change it so a tile that needs attention stands out.
    $chip = ['amber' => 'bg-amber text-ink', 'danger' => 'bg-danger-tint text-danger'][$tone] ?? 'bg-lime text-ink';
    $good ??= $trend === 'up';
    $deltaClass = $trend === 'flat' ? 'bg-ice text-ink-soft ring-line' : ($good ? 'bg-emerald-tint text-emerald-strong ring-emerald/20' : 'bg-danger-tint text-danger ring-danger/15');
    $tag = $href ? 'a' : 'div';
@endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @endif data-slot="stat" {{ $attributes->class(['group relative flex min-w-0 flex-col gap-3 rounded-[var(--radius-card)] border border-line-sky bg-paper p-5', 'transition-colors hover:border-ink focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-ring/30' => $href]) }}>
    <div class="flex items-start justify-between gap-3">
        <p class="text-sm font-semibold text-ink-soft">{{ $label }}</p>
        @if ($icon)<span class="grid size-10 shrink-0 place-items-center rounded-xl {{ $chip }}" aria-hidden="true"><x-lucide :name="$icon" class="size-5" /></span>@endif
    </div>
    <div class="flex flex-wrap items-baseline gap-x-2.5 gap-y-1">
        <p class="price font-display text-3xl font-semibold tracking-tight leading-none text-ink">{{ $slot->isNotEmpty() ? $slot : $value }}</p>
        @if ($delta !== null)
            <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $deltaClass }}">
                @if ($trend === 'up')<x-lucide name="trending-up" class="size-3.5" />@elseif ($trend === 'down')<x-lucide name="trending-down" class="size-3.5" />@endif{{ $delta }}
            </span>
        @endif
    </div>
    @if ($hint)<p class="text-sm text-ink-soft">{{ $hint }}</p>@endif
    @if ($href)<x-lucide name="arrow-up-right" class="absolute bottom-5 right-5 size-4 text-line-strong transition-colors group-hover:text-ink" />@endif
</{{ $tag }}>
