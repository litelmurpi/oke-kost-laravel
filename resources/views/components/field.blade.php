@props(['label', 'for' => null, 'error' => null, 'hint' => null, 'optional' => false])

<div class="flex flex-col gap-1.5">
    <label @if($for) for="{{ $for }}" @endif class="text-[13.5px] font-semibold text-[var(--text)] flex items-baseline gap-1.5">
        <span>{{ $label }}</span>
        @if($optional)
            <span class="text-[12px] font-normal text-[var(--text-3)]">(opsional)</span>
        @endif
    </label>
    {{ $slot }}
    @if($error)
        <p class="text-[12.5px] font-semibold text-[var(--late)]" role="alert">{{ $error }}</p>
    @elseif($hint)
        <p class="text-[12.5px] text-[var(--text-3)]">{{ $hint }}</p>
    @endif
</div>
