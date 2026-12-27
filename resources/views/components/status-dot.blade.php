@props([
    'tone' => 'neutral',
    'label' => null,
])

@php
    $dotColor = match ($tone) {
        'ok', 'up', 'lunas' => 'var(--cb-up)',
        'pending', 'warn', 'dicek' => 'var(--cb-warn)',
        'late', 'down', 'telat' => 'var(--cb-down)',
        'info', 'sea', 'diproses' => 'var(--cb-sea)',
        default => 'var(--cb-faint)',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 whitespace-nowrap text-[12.5px] font-semibold text-[var(--cb-text)]']) }}>
    <span class="w-2 h-2 rounded-full shrink-0" style="background: {{ $dotColor }}" aria-hidden="true"></span>
    <span>{{ $label ?? $slot }}</span>
</span>
