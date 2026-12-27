@props(['back' => null, 'title' => null, 'subtitle' => null])

<header class="sticky top-0 z-20 flex items-center gap-2 min-h-[56px] px-4 py-2 bg-[var(--glass-bg)] backdrop-blur-xl border-b border-[var(--divider)]">
    @if($back)
        <a href="{{ $back }}" class="w-10 h-10 -ml-2 rounded-[var(--r-md)] grid place-items-center text-[var(--text)] hover:bg-[var(--surface-sunken)]" aria-label="Kembali">
            <x-icon name="chevron-left" class="w-5 h-5" />
        </a>
    @endif
    <div class="flex-1 min-w-0">
        @if($title)
            <h1 class="text-[17px] font-semibold truncate text-[var(--text)]">{{ $title }}</h1>
        @endif
        @if($subtitle)
            <p class="text-[12.5px] text-[var(--text-3)] truncate">{{ $subtitle }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex items-center gap-1.5 shrink-0">{{ $actions }}</div>
    @endisset
</header>
