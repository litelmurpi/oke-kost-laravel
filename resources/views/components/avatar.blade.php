@props(['name', 'size' => 'md'])

@php
$hues = [206, 162, 36, 12, 181, 265];
$h = $hues[abs(crc32($name)) % count($hues)];
$dim = match($size) {
    'sm' => 'w-8 h-8 text-xs',
    'lg' => 'w-12 h-12 text-base',
    default => 'w-10 h-10 text-sm',
};
@endphp

<span {{ $attributes->merge(['class' => "inline-grid place-items-center rounded-full font-bold shrink-0 select-none tracking-[0.02em] {$dim}"]) }}
      style="background: hsl({{ $h }} calc(62% * var(--cb-sat, 1)) 88%); color: hsl({{ $h }} calc(45% * var(--cb-sat, 1)) 24%);"
      aria-hidden="true">
    {{ \App\Support\Format::initials($name) }}
</span>
