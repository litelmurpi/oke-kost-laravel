@props([
    'openVar' => 'open',
    'title' => 'Detail',
    'subtitle' => null,
])

<div x-show="{{ $openVar }}"
     x-cloak
     @keydown.escape.window="{{ $openVar }} = false"
     class="fixed inset-0 z-50"
     role="dialog"
     aria-modal="true"
     aria-label="{{ $title }}">
    <div @click="{{ $openVar }} = false"
         class="absolute inset-0 bg-[#0e1820]/30 dark:bg-black/60 backdrop-blur-[6px]"></div>

    <div class="cb-float absolute inset-0 sm:inset-auto sm:top-3 sm:right-3 sm:bottom-3 sm:w-[min(460px,calc(100vw-24px))] sm:rounded-[28px] flex flex-col overflow-hidden">
        <div class="flex items-start justify-between gap-3 px-6 py-5 border-b border-[var(--cb-line)]">
            <div class="min-w-0">
                <h3 class="text-[20px] font-bold tracking-tight text-[var(--cb-text)] truncate">{{ $title }}</h3>
                @if($subtitle)
                    <p class="text-[12.5px] text-[var(--cb-faint)] mt-0.5">{{ $subtitle }}</p>
                @endif
            </div>
            <button type="button" @click="{{ $openVar }} = false"
                    class="w-9 h-9 rounded-full grid place-items-center text-[var(--cb-muted)] hover:bg-[var(--cb-well)] hover:text-[var(--cb-text)] shrink-0"
                    aria-label="Tutup">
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
</div>
