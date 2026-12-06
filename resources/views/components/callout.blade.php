@props(['tone' => 'info', 'icon' => null])

@php
$styles = [
    'info'    => 'bg-[var(--info-soft)] text-[var(--info)]',
    'pending' => 'bg-[var(--pending-soft)] text-[var(--pending)]',
    'late'    => 'bg-[var(--late-soft)] text-[var(--late)]',
    'ok'      => 'bg-[var(--ok-soft)] text-[var(--ok)]',
    'neutral' => 'bg-[var(--surface-sunken)] text-[var(--text-2)]',
];
$defaultIcons = [
    'info' => 'info',
    'pending' => 'triangle-alert',
    'late' => 'circle-alert',
    'ok' => 'circle-check',
    'neutral' => 'info',
];
$iconName = $icon ?? ($defaultIcons[$tone] ?? 'info');
$cls = $styles[$tone] ?? $styles['info'];
@endphp

<div {{ $attributes->merge(['class' => "flex gap-3 items-start p-3.5 rounded-[var(--r-md)] text-[13.5px] leading-relaxed {$cls}"]) }}>
    <x-icon :name="$iconName" class="w-4 h-4 mt-0.5 shrink-0" />
    <div class="flex-1 min-w-0">{{ $slot }}</div>
</div>
