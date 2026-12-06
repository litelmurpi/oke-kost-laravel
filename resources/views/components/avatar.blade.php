@props(['name', 'size' => 'md'])

@php
$palette = [
    ['#E2EDE6', '#24493C'],
    ['#E2EAF0', '#2F5670'],
    ['#F5EBD5', '#6B4606'],
    ['#F1E4E0', '#7D2F1A'],
    ['#ECE7DE', '#3F433E'],
    ['#E8E4F0', '#463C66'],
];
$idx = abs(crc32($name)) % count($palette);
[$bg, $fg] = $palette[$idx];
$dim = match($size) {
    'sm' => 'w-8 h-8 text-xs',
    'lg' => 'w-12 h-12 text-base',
    default => 'w-10 h-10 text-sm',
};
@endphp

<span {{ $attributes->merge(['class' => "inline-grid place-items-center rounded-full font-bold shrink-0 select-none {$dim}"]) }} style="background: {{ $bg }}; color: {{ $fg }};" aria-hidden="true">
    {{ \App\Support\Format::initials($name) }}
</span>
