@props([
    'title',
    'subtitle' => null,
    'centerLabel' => 'Total',
    'segments' => [],
])

@php
    $defaultPalette = ['var(--cb-c1)', 'var(--cb-c3)', 'var(--cb-c4)', 'var(--cb-c5)', 'var(--cb-c2)'];
    $segs = collect($segments)->values()->map(fn ($s, $idx) => [
        'label' => (string) ($s['label'] ?? ''),
        'value' => (int) ($s['value'] ?? 0),
        'color' => (string) ($s['color'] ?? $defaultPalette[$idx % count($defaultPalette)]),
    ]);

    $total = $segs->sum('value');
    $safeTotal = max(1, $total);
    $r = 46;
    $circ = 2 * pi() * $r;
    $gapPx = 4;
    $accum = 0;

    $arcs = $segs->map(function ($s) use ($safeTotal, $circ, $gapPx, &$accum) {
        $fraction = $s['value'] / $safeTotal;
        $rawLen = $fraction * $circ;
        $len = max(0, $rawLen - ($rawLen > $gapPx ? $gapPx : 0));
        $offset = -($accum + ($rawLen > $gapPx ? $gapPx / 2 : 0));
        $accum += $rawLen;
        return array_merge($s, [
            'len' => round($len, 2),
            'offset' => round($offset, 2),
            'pct' => round($fraction * 100),
        ]);
    });
@endphp

<div {{ $attributes->merge(['class' => 'cb-pane flex flex-col gap-4']) }}
     x-data="{
        hovered: null,
        total: {{ $total }},
        centerLabel: @js($centerLabel),
        arcs: @js($arcs->all())
     }">
    <div>
        <h2 class="text-[15px] font-semibold text-[var(--cb-text)]">{{ $title }}</h2>
        @if($subtitle)
            <p class="text-[12.5px] text-[var(--cb-faint)] mt-0.5">{{ $subtitle }}</p>
        @endif
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-[minmax(0,1fr)_148px] items-center gap-4">
        <div class="min-w-0 flex flex-col gap-1">
            <div class="num text-[26px] font-semibold leading-tight text-[var(--cb-text)] mb-1">{{ $total }}</div>
            @foreach($arcs as $idx => $arc)
                <button type="button"
                        @mouseenter="hovered = {{ $idx }}"
                        @mouseleave="hovered = null"
                        @click="hovered = hovered === {{ $idx }} ? null : {{ $idx }}"
                        class="-ml-2 w-[calc(100%+8px)] flex items-center justify-between gap-2 px-2 py-1.5 rounded-[10px] text-left transition-all"
                        :class="hovered !== null && hovered !== {{ $idx }} ? 'opacity-40' : 'hover:bg-[var(--cb-well)]'">
                    <span class="flex items-center gap-2 min-w-0">
                        <span class="w-2.5 h-2.5 rounded-[3px] shrink-0" style="background: {{ $arc['color'] }}"></span>
                        <span class="text-[12.5px] font-medium text-[var(--cb-muted)] truncate">{{ $arc['label'] }}</span>
                    </span>
                    <span class="text-[12.5px] tabular font-semibold text-[var(--cb-text)] shrink-0">
                        {{ $arc['value'] }} <span class="text-[11px] font-normal text-[var(--cb-faint)]">({{ $arc['pct'] }}%)</span>
                    </span>
                </button>
            @endforeach
        </div>

        <div class="relative w-[144px] h-[144px] justify-self-center shrink-0">
            <svg viewBox="0 0 120 120" class="w-full h-full -rotate-90 overflow-visible" aria-hidden="true">
                <circle cx="60" cy="60" r="{{ $r }}" fill="none" stroke="var(--cb-well)" stroke-width="15" />
                @if($total > 0)
                    @foreach($arcs as $idx => $arc)
                        @if($arc['value'] > 0)
                            <circle cx="60" cy="60" r="{{ $r }}"
                                    fill="none"
                                    stroke="{{ $arc['color'] }}"
                                    stroke-width="15"
                                    stroke-dasharray="{{ $arc['len'] }} {{ round($circ, 2) }}"
                                    stroke-dashoffset="{{ $arc['offset'] }}"
                                    class="cursor-pointer transition-all duration-150"
                                    :style="hovered !== null && hovered !== {{ $idx }} ? 'opacity: 0.32' : 'opacity: 1'"
                                    :stroke-width="hovered === {{ $idx }} ? 18 : 15"
                                    @mouseenter="hovered = {{ $idx }}"
                                    @mouseleave="hovered = null"
                                    @click="hovered = hovered === {{ $idx }} ? null : {{ $idx }}" />
                        @endif
                    @endforeach
                @endif
            </svg>
            <div class="absolute inset-0 flex flex-col items-center justify-center text-center pointer-events-none px-3">
                <span class="num text-[22px] font-semibold leading-none text-[var(--cb-text)]"
                      x-text="hovered !== null && arcs[hovered] ? arcs[hovered].pct + '%' : total"></span>
                <span class="text-[11px] font-medium text-[var(--cb-faint)] mt-1 truncate max-w-[82px]"
                      x-text="hovered !== null && arcs[hovered] ? arcs[hovered].label : centerLabel"></span>
            </div>
        </div>
    </div>
</div>
