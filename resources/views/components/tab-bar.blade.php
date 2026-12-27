@props(['label', 'items' => []])

<div x-data="{
        dark: document.documentElement.classList.contains('dark'),
        palOpen: false,
        toggleTheme() {
            this.dark = !document.documentElement.classList.contains('dark');
            document.documentElement.dataset.theme = this.dark ? 'dark' : 'light';
            document.documentElement.classList.toggle('dark', this.dark);
            try { localStorage.setItem('okekost-theme', this.dark ? 'dark' : 'light'); } catch (e) {}
        }
     }">

    <dialog id="appearance-dialog" aria-labelledby="appearance-title" x-bind="modalKeyboard"
            x-effect="if (palOpen && !$el.open) $el.showModal(); else if (!palOpen && $el.open) $el.close()"
            @close="if (!$el.open) { palOpen = false; dark = document.documentElement.classList.contains('dark'); }"
            @click.self="palOpen = false"
            class="cb-float fixed inset-x-0 bottom-[80px] top-auto mx-auto w-[calc(100%-1.5rem)] max-w-[360px] max-h-[calc(100dvh-6rem)] overflow-y-auto rounded-[22px] text-[var(--cb-text)] backdrop:bg-[#0e1820]/30 lg:inset-x-auto lg:bottom-0 lg:top-0 lg:left-[156px] lg:my-auto lg:w-[272px]">
        <div class="p-4">
            <div class="flex items-center justify-between mb-3">
                <h2 id="appearance-title" class="text-[14px] font-bold">Tampilan Corbel</h2>
                <button type="button" @click="palOpen = false" class="w-8 h-8 rounded-full grid place-items-center hover:bg-[var(--cb-well)]" aria-label="Tutup tampilan" autofocus>
                    <x-icon name="x" class="w-4 h-4" />
                </button>
            </div>
            <x-palette-picker :compact="true" />
        </div>
    </dialog>

    <nav aria-label="{{ $label }}"
         class="oke-dock fixed bottom-[max(0.75rem,env(safe-area-inset-bottom))] left-1/2 -translate-x-1/2 z-40 w-[calc(100%-20px)] max-w-[430px] rounded-[28px] px-1.5 py-1.5 flex items-center gap-0.5 lg:left-4 lg:top-1/2 lg:-translate-y-1/2 lg:translate-x-0 lg:bottom-auto lg:w-[132px] lg:max-w-none lg:max-h-[95dvh] lg:overflow-y-auto lg:flex-col lg:py-2.5 lg:px-2 lg:gap-1.5">

        <div class="flex flex-1 min-w-0 items-center gap-0.5 lg:flex-col lg:w-full lg:gap-1">
            @foreach($items as $item)
                @php
                    $active = $item['active'] ?? false;
                    $badge = $item['badge'] ?? 0;
                @endphp
                <a href="{{ $item['href'] }}"
                   class="cb-dock-btn min-h-10 flex-1 min-w-0 flex-col gap-0.5 py-1 px-0.5 text-[10px] font-semibold lg:flex-none lg:w-full lg:min-h-11 lg:flex-row lg:!justify-start lg:gap-2 lg:px-2.5 lg:text-[12px]"
                   @if($active) aria-current="page" @endif>
                    <span class="relative shrink-0 {{ $active ? 'text-[var(--cb-mint)] lg:text-current' : '' }}">
                        <x-icon :name="$item['icon']" class="w-[18px] h-[18px]" />
                        @if($badge > 0)
                            <span aria-hidden="true" class="absolute -top-1.5 -right-2 min-w-[15px] h-[15px] px-1 rounded-full bg-[var(--cb-coral)] text-[#14202a] text-[9px] font-bold grid place-items-center leading-none">{{ $badge > 9 ? '9+' : $badge }}</span>
                        @endif
                    </span>
                    <span class="leading-tight">{{ $item['label'] }}</span>
                    @if($badge > 0)
                        <span class="sr-only">({{ $badge }} perlu perhatian)</span>
                    @endif
                </a>
            @endforeach
        </div>

        <span class="w-px h-6 bg-white/15 mx-1 shrink-0 lg:w-full lg:h-px lg:mx-0 lg:my-0.5" aria-hidden="true"></span>

        <button type="button" @click="palOpen = true"
                class="cb-dock-btn w-9 h-10 shrink-0 lg:w-full lg:min-h-11 lg:!justify-start lg:gap-2 lg:px-2.5 lg:text-[12px] lg:font-semibold"
                aria-haspopup="dialog" aria-controls="appearance-dialog" :aria-expanded="palOpen">
            <x-icon name="sparkles" class="w-[17px] h-[17px] shrink-0" />
            <span class="sr-only lg:not-sr-only">Tampilan</span>
        </button>

        <button type="button" @click="toggleTheme()"
                class="cb-dock-btn hidden lg:flex lg:w-full lg:min-h-11 lg:!justify-start lg:gap-2 lg:px-2.5 lg:text-[12px] lg:font-semibold">
            <span x-show="!dark" class="shrink-0"><x-icon name="moon" class="w-[17px] h-[17px]" /></span>
            <span x-show="dark" x-cloak class="shrink-0"><x-icon name="sun" class="w-[17px] h-[17px]" /></span>
            <span x-text="dark ? 'Mode terang' : 'Mode gelap'">Mode gelap</span>
        </button>
    </nav>
</div>
