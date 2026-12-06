@props(['flush' => false, 'sunken' => false])

<div {{ $attributes->class([
    'oke-card',
    'oke-card-flush' => $flush,
    'oke-card-sunken' => $sunken,
]) }}>
    {{ $slot }}
</div>
