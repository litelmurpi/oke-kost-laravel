@props(['label', 'items' => []])

<div x-data="{
        dark: document.documentElement.classList.contains('dark'),
        palOpen: false,
        toggleTheme() {
            this.dark = !this.dark;
            document.documentElement.dataset.theme = this.dark ? 'dark' : 'light';
            document.documentElement.classList.toggle('dark', this.dark);
            try { localStorage.setItem('okekost-theme', this.dark ? 'dark' : 'light'); } catch (e) {}
        }
     }"
     @keydown.escape.window="palOpen = false">

    {{-- Mobile backdrop when appearance popover is open --}}
    <div x-show="palOpen"
         x-cloak
         @click="palOpen = false"
         class="fixed inset-0 z-40 bg-[#0e1820]/25 backdrop-blur-[2px] lg:hidden"
         aria-hidden="true"></div>

    {{-- Appearance Popover (Viewport-centered on mobile, beside dock on desktop) --}}
    <div x-show="palOpen"
         x-cloak
         @click.outside="palOpen = false"
         role="dialog"
         aria-label="Tampilan Corbel"
         class="cb-float fixed inset-x-3 bottom-[80px] mx-auto w-auto max-w-[360px] lg:inset-x-auto lg:bottom-auto lg:left-[92px] lg:top-1/2 lg:-translate-y-1/2 lg:w-[272px] rounded-[22px] p-4 text-[var(--cb-text)] z-50">
        <div class="flex items-center justify-between mb-3">
            <b class="text-[14px] font-bold">Tampilan Corbel</b>
            <button type="button" @click="palOpen = false" class="w-7 h-7 rounded-full grid place-items-center hover:bg-[var(--cb-well)]" aria-label="Tutup">
                <x-icon name="x" class="w-4 h-4" />
            </button>
        </div>
        <x-palette-picker :compact="true" />
    </div>

    {{-- Floating Dark Pill Dock --}}
    <nav aria-label="{{ $label }}"
         class="oke-dock fixed bottom-3 left-1/2 -translate-x-1/2 z-40 w-[calc(100%-20px)] max-w-[430px] rounded-full px-1.5 py-1.5 flex items-center gap-0.5 lg:left-4 lg:top-1/2 lg:-translate-y-1/2 lg:translate-x-0 lg:bottom-auto lg:w-[64px] lg:max-w-none lg:flex-col lg:py-2.5 lg:px-2 lg:gap-1.5">

        <div class="flex flex-1 min-w-0 items-center gap-0.5 lg:flex-col lg:w-full lg:gap-1">
            @foreach($items as $item)
                @php
                    $active = $item['active'] ?? false;
                    $badge = $item['badge'] ?? 0;
                @endphp
                <a href="{{ $item['href'] }}"
                   title="{{ $item['label'] }}"
                   class="cb-dock-btn group flex-1 min-w-0 flex-col gap-0.5 py-1.5 px-1 lg:flex-none lg:w-11 lg:h-11 lg:p-0 text-[10px] font-semibold"
                   @if($active) aria-current="page" @endif>
                    <span class="relative {{ $active ? 'text-[var(--cb-mint)] lg:text-current' : '' }}">
                        <x-icon :name="$item['icon']" class="w-[18px] h-[18px] lg:w-[19px] lg:h-[19px]" />
                        @if($badge > 0)
                            <span class="absolute -top-1.5 -right-2 min-w-[15px] h-[15px] px-1 rounded-full bg-[var(--cb-coral)] text-[#14202a] text-[9px] font-bold grid place-items-center leading-none">{{ $badge > 9 ? '9+' : $badge }}</span>
                        @endif
                    </span>
                    <span class="leading-none truncate max-w-full lg:hidden">{{ $item['label'] }}</span>
                    <span class="hidden lg:block pointer-events-none opacity-0 group-hover:opacity-100 group-focus-visible:opacity-100 transition-opacity absolute left-[calc(100%+14px)] top-1/2 -translate-y-1/2 px-2.5 py-1.5 rounded-[10px] cb-float text-[var(--cb-text)] text-[12px] font-semibold whitespace-nowrap">
                        {{ $item['label'] }}
                    </span>
                </a>
            @endforeach
        </div>

        <span class="w-px h-6 bg-white/15 mx-1 shrink-0 lg:w-7 lg:h-px lg:mx-0 lg:my-0.5" aria-hidden="true"></span>

        {{-- Mobile: Single compact Appearance button (Palette + Light/Dark in one centered popover) --}}
        <button type="button"
                @click="palOpen = !palOpen"
                class="cb-dock-btn w-9 h-9 shrink-0 lg:hidden"
                :aria-expanded="palOpen"
                aria-label="Atur tampilan dan palet warna">
            <x-icon name="sparkles" class="w-[17px] h-[17px]" />
        </button>

        {{-- Desktop: Both Palette popover & direct 1-click Light/Dark toggle --}}
        <div class="hidden lg:flex lg:flex-col lg:gap-1">
            <button type="button"
                    @click="palOpen = !palOpen"
                    class="cb-dock-btn group w-11 h-11 shrink-0"
                    :aria-expanded="palOpen"
                    aria-label="Pilih palet warna">
                <x-icon name="sparkles" class="w-[17px] h-[17px]" />
                <span class="pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity absolute left-[calc(100%+14px)] top-1/2 -translate-y-1/2 px-2.5 py-1.5 rounded-[10px] cb-float text-[var(--cb-text)] text-[12px] font-semibold whitespace-nowrap">
                    Palet Warna
                </span>
            </button>

            <button type="button"
                    @click="toggleTheme()"
                    class="cb-dock-btn group w-11 h-11 shrink-0"
                    :aria-label="dark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'">
                <span x-show="!dark"><x-icon name="moon" class="w-[18px] h-[18px]" /></span>
                <span x-show="dark" x-cloak><x-icon name="sun" class="w-[18px] h-[18px]" /></span>
                <span class="pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity absolute left-[calc(100%+14px)] top-1/2 -translate-y-1/2 px-2.5 py-1.5 rounded-[10px] cb-float text-[var(--cb-text)] text-[12px] font-semibold whitespace-nowrap"
                      x-text="dark ? 'Mode Terang' : 'Mode Gelap'"></span>
            </button>
        </div>
    </nav>
</div>
