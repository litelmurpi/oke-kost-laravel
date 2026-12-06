@props(['label' => null])

<div {{ $attributes->merge(['class' => 'flex flex-col divide-y divide-[var(--divider)]']) }} role="list" @if($label) aria-label="{{ $label }}" @endif>
    {{ $slot }}
</div>
