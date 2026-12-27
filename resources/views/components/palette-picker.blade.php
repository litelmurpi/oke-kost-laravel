@props(['compact' => false])

<div x-data="{
        palette: document.documentElement.dataset.palette || 'pastel',
        dark: document.documentElement.classList.contains('dark'),
        palettes: [
            { id: 'pastel', label: 'Pastel', sw: ['#a9d2f1', '#a7e1ca', '#f1e08f', '#f6b4a3'] },
            { id: 'mono',   label: 'Mono',   sw: ['#121212', '#ffffff', '#e2e2de', '#a6a6a1'] },
            { id: 'sage',   label: 'Sage',   sw: ['#234a3a', '#bfe0c4', '#ece2a8', '#e9c9a7'] },
            { id: 'ocean',  label: 'Ocean',  sw: ['#173f5f', '#9fcbef', '#9fdce0', '#8fc6d6'] },
        ],
        setPalette(id) {
            this.palette = id;
            document.documentElement.dataset.palette = id;
            try { localStorage.setItem('okekost-palette', id); } catch (e) {}
        },
        setTheme(isDark) {
            this.dark = isDark;
            document.documentElement.dataset.theme = isDark ? 'dark' : 'light';
            document.documentElement.classList.toggle('dark', isDark);
            try { localStorage.setItem('okekost-theme', isDark ? 'dark' : 'light'); } catch (e) {}
        }
     }"
     {{ $attributes->merge(['class' => 'flex flex-col gap-3']) }}>
    <div class="grid {{ $compact ? 'grid-cols-2' : 'grid-cols-2 sm:grid-cols-4' }} gap-2" role="radiogroup" aria-label="Pilih palet warna">
        <template x-for="p in palettes" :key="p.id">
            <button type="button"
                    role="radio"
                    :aria-checked="palette === p.id"
                    @click="setPalette(p.id)"
                    class="flex items-center gap-2.5 rounded-[14px] p-2 pr-3 text-[13px] font-semibold transition-all text-left"
                    :class="palette === p.id ? 'bg-[var(--cb-glass-3)] ring-[1.5px] ring-[var(--cb-text)]' : 'bg-[var(--cb-glass-2)] ring-1 ring-[var(--cb-line-2)] hover:bg-[var(--cb-glass-3)]'">
                <span class="grid h-7 w-7 shrink-0 grid-cols-2 overflow-hidden rounded-[9px] ring-1 ring-black/10" aria-hidden="true">
                    <template x-for="c in p.sw" :key="c">
                        <i :style="'background:' + c"></i>
                    </template>
                </span>
                <span class="truncate" x-text="p.label"></span>
            </button>
        </template>
    </div>

    <div class="flex items-center justify-between gap-2 pt-1">
        <span class="text-[12px] font-semibold text-[var(--cb-muted)]">Mode Tampilan</span>
        <div class="cb-well inline-grid grid-cols-2 rounded-full p-[3px]">
            <button type="button" @click="setTheme(false)"
                    class="px-3 py-1 rounded-full text-[12px] font-semibold transition-colors"
                    :class="!dark ? 'bg-[var(--cb-glass-3)] text-[var(--cb-text)] shadow-xs' : 'text-[var(--cb-muted)]'">
                Terang
            </button>
            <button type="button" @click="setTheme(true)"
                    class="px-3 py-1 rounded-full text-[12px] font-semibold transition-colors"
                    :class="dark ? 'bg-[var(--cb-glass-3)] text-[var(--cb-text)] shadow-xs' : 'text-[var(--cb-muted)]'">
                Gelap
            </button>
        </div>
    </div>
</div>
