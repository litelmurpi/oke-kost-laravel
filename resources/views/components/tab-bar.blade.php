@props(['label', 'items' => []])

<nav aria-label="{{ $label }}" class="sticky bottom-0 z-30 mt-auto h-[var(--tabbar-h)] bg-[var(--surface)]/95 backdrop-blur border-t border-[var(--border)] grid" style="grid-template-columns: repeat({{ count($items) }}, minmax(0, 1fr));">
    @foreach($items as $item)
        @php
            $active = $item['active'] ?? false;
            $badge = $item['badge'] ?? 0;
        @endphp
        <a href="{{ $item['href'] }}"
           class="relative flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold transition-colors {{ $active ? 'text-[var(--accent)]' : 'text-[var(--text-3)] hover:text-[var(--text)]' }}"
           @if($active) aria-current="page" @endif>
            <span class="relative">
                <x-icon :name="$item['icon']" class="w-5 h-5" />
                @if($badge > 0)
                    <span class="absolute -top-1.5 -right-2.5 min-w-[16px] h-4 px-1 rounded-full bg-[var(--late)] text-white text-[10px] font-bold grid place-items-center">{{ $badge > 9 ? '9+' : $badge }}</span>
                @endif
            </span>
            <span>{{ $item['label'] }}</span>
        </a>
    @endforeach
</nav>
