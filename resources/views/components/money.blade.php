@props(['value' => 0, 'size' => 'md'])

@php
$v = (int) round($value);
$neg = $v < 0;
$formatted = \App\Support\Format::number(abs($v));
$sizeClass = match($size) {
    'sm' => 'text-[14px]',
    'lg' => 'text-[22px]',
    'xl' => 'text-[28px]',
    default => 'text-[17px]',
};
@endphp

<span {{ $attributes->merge(['class' => "num inline-flex items-baseline gap-0.5 text-[var(--text)] {$sizeClass}"]) }}>
    <span class="sr-only">{{ $neg ? 'minus ' : '' }}{{ $formatted }} rupiah</span>
    <span class="text-[0.65em] font-medium opacity-75" aria-hidden="true">{{ $neg ? '−' : '' }}Rp</span>
    <span aria-hidden="true">{{ $formatted }}</span>
</span>
