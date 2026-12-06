@props(['tone' => 'neutral', 'plain' => false])

@php
$styles = [
    'neutral' => 'bg-[var(--neutral-soft)] text-[var(--neutral)]',
    'ok'      => 'bg-[var(--ok-soft)] text-[var(--ok)]',
    'late'    => 'bg-[var(--late-soft)] text-[var(--late)]',
    'pending' => 'bg-[var(--pending-soft)] text-[var(--pending)]',
    'info'    => 'bg-[var(--info-soft)] text-[var(--info)]',
];
$cls = $plain ? 'bg-[var(--surface-sunken)] text-[var(--text-2)]' : ($styles[$tone] ?? $styles['neutral']);
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 h-6 px-2.5 rounded-full text-xs font-semibold whitespace-nowrap leading-none {$cls}"]) }}>
    @if(! $plain)
        <span class="w-1.5 h-1.5 rounded-full bg-current" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</span>
