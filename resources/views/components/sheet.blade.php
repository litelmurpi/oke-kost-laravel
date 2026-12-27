@props([
    'openVar' => 'open',
    'title' => 'Detail',
    'subtitle' => null,
    'returnTo' => null,
])

<dialog aria-labelledby="{{ $openVar }}-title"
        x-effect="if ({{ $openVar }} && !$el.open) $el.showModal(); else if (!{{ $openVar }} && $el.open) $el.close()"
        @close="if (!$el.open) { {{ $openVar }} = false; document.getElementById(@js($returnTo))?.focus(); }"
        @click.self="{{ $openVar }} = false"
        x-bind="modalKeyboard"
        class="fixed inset-0 m-0 max-h-none max-w-none w-full h-full bg-transparent text-[var(--cb-text)] backdrop:bg-[#0e1820]/40 backdrop:backdrop-blur-sm sm:inset-auto sm:top-3 sm:right-3 sm:bottom-3 sm:w-[min(460px,calc(100vw-24px))] sm:h-auto sm:rounded-[28px]">

    <div class="cb-float h-full flex flex-col overflow-hidden">
        <div class="flex items-start justify-between gap-3 px-6 py-5 border-b border-[var(--cb-line)]">
            <div class="min-w-0">
                <h2 id="{{ $openVar }}-title" class="text-[20px] font-bold tracking-tight text-[var(--cb-text)]">{{ $title }}</h2>
                @if($subtitle)
                    <p class="text-[12.5px] text-[var(--cb-faint)] mt-0.5">{{ $subtitle }}</p>
                @endif
            </div>
            <button type="button" @click="{{ $openVar }} = false"
                    class="w-9 h-9 rounded-full grid place-items-center text-[var(--cb-muted)] hover:bg-[var(--cb-well)] hover:text-[var(--cb-text)] shrink-0"
                    aria-label="Tutup" autofocus>
                <x-icon name="x" class="w-5 h-5" />
            </button>
        </div>

        <div class="flex-1 overflow-y-auto p-6">
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="px-6 py-3.5 border-t border-[var(--cb-line)] flex items-center justify-end gap-2">
                {{ $footer }}
            </div>
        @endisset
    </div>
</dialog>
