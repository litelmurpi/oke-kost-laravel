@props(['icon', 'tone' => 'neutral'])

@php
$styles = [
    'neutral' => 'bg-[var(--neutral-soft)] text-[var(--neutral)]',
    'ok'      => 'bg-[var(--ok-soft)] text-[var(--ok)]',
    'late'    => 'bg-[var(--late-soft)] text-[var(--late)]',
    'pending' => 'bg-[var(--pending-soft)] text-[var(--pending)]',
    'info'    => 'bg-[var(--info-soft)] text-[var(--info)]',
];
$cls = $styles[$tone] ?? $styles['neutral'];
@endphp

<span class="w-9 h-9 rounded-[var(--r-sm)] grid place-items-center shrink-0 {{ $cls }}" aria-hidden="true">
    <x-icon :name="$icon" class="w-[18px] h-[18px]" />
</span>
