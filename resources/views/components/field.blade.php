@props(['label', 'for' => null, 'error' => null, 'hint' => null, 'optional' => false])

<div class="flex flex-col gap-1.5" @if($for && ($hint || $error)) data-field-for="{{ $for }}" @endif>
    <label @if($for) for="{{ $for }}" @endif class="text-[13.5px] font-semibold text-[var(--text)] flex items-baseline gap-1.5">
        <span>{{ $label }}</span>
        @if($optional)
            <span class="text-[12px] font-normal text-[var(--text-3)]">(opsional)</span>
        @endif
    </label>
    {{ $slot }}
    @if($hint)
        <p @if($for) id="{{ $for }}-hint" data-field-description @endif class="text-[12.5px] text-[var(--text-3)]">{{ $hint }}</p>
    @endif
    @if($error)
        <p @if($for) id="{{ $for }}-error" data-field-description data-field-error @endif class="text-[12.5px] font-semibold text-[var(--late)]" role="alert">{{ $error }}</p>
    @endif
</div>
