@props(['href' => null, 'title', 'subtitle' => null, 'wrap' => false, 'chevron' => true])

<div role="listitem" class="relative">
    @if($href)
        <a href="{{ $href }}" {{ $attributes->merge(['class' => 'flex items-center gap-3 min-h-[60px] px-4 py-3 text-left w-full hover:bg-[var(--surface-hover)] active:bg-[var(--surface-sunken)] transition-colors']) }}>
            @isset($leading) {{ $leading }} @endisset
            <span class="flex-1 min-w-0">
                <span class="block text-[15px] font-semibold leading-snug text-[var(--text)]">{{ $title }}</span>
                @if($subtitle)
                    <span class="block text-[13px] text-[var(--text-3)] mt-0.5 leading-snug {{ $wrap ? '' : 'truncate' }}">{{ $subtitle }}</span>
                @endif
            </span>
            @isset($trailing)
                <span class="flex items-center gap-2 shrink-0 text-right text-[13px] text-[var(--text-2)]">{{ $trailing }}</span>
            @endisset
            @if($chevron)
                <x-icon name="chevron-right" class="w-[18px] h-[18px] text-[var(--cb-faint)] shrink-0" />
            @endif
        </a>
    @else
        <div {{ $attributes->merge(['class' => 'flex items-center gap-3 min-h-[60px] px-4 py-3 text-left w-full']) }}>
            @isset($leading) {{ $leading }} @endisset
            <span class="flex-1 min-w-0">
                <span class="block text-[15px] font-semibold leading-snug text-[var(--text)]">{{ $title }}</span>
                @if($subtitle)
                    <span class="block text-[13px] text-[var(--text-3)] mt-0.5 leading-snug {{ $wrap ? '' : 'truncate' }}">{{ $subtitle }}</span>
                @endif
            </span>
            @isset($trailing)
                <span class="flex items-center gap-2 shrink-0 text-right text-[13px] text-[var(--text-2)]">{{ $trailing }}</span>
            @endisset
        </div>
    @endif
</div>
