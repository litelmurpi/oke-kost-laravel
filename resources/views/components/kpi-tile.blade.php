@props([
    'tone' => 'sky',
    'label',
    'value',
    'sub' => null,
    'delta' => null,
    'deltaDown' => false,
    'moreLabel' => null,
    'chart' => 'sparkline',
    'percent' => 0,
    'points' => [35, 52, 44, 68, 60, 82],
    'href' => null,
])

@php
    $toneClass = match ($tone) {
        'mint' => 'cb-mint',
        'lemon' => 'cb-lemon',
        'coral' => 'cb-coral',
        default => 'cb-sky',
    };

    $pts = collect($points)->map(fn ($v) => (float) $v)->values();
    if ($pts->count() < 2) {
        $pts = collect([40, 60, 50, 75]);
    }
    $min = $pts->min();
    $max = $pts->max();
    $span = max(1, $max - $min);
    $count = $pts->count();

    $sparkCoords = $pts->map(function ($v, $i) use ($count, $min, $span) {
        $x = round(4 + ($i / max(1, $count - 1)) * 72, 1);
        $y = round(34 - (($v - $min) / $span) * 26, 1);
        return [$x, $y];
    });
    $sparkLine = $sparkCoords->map(fn ($c) => "{$c[0]},{$c[1]}")->implode(' ');
    $lastCoord = $sparkCoords->last() ?? [76, 18];

    $pct = max(0, min(100, (float) $percent));
    $ringCircumference = round(2 * pi() * 17, 2);
    $ringOffset = round($ringCircumference * (1 - $pct / 100), 2);
@endphp

<article {{ $attributes->merge(['class' => "cb-tile {$toneClass} flex flex-col justify-between gap-3 px-4 sm:px-5 pt-4 pb-3.5 min-w-0"]) }}>
    <div class="text-[12.5px] font-semibold text-[var(--cb-muted)] leading-snug">{{ $label }}</div>

    <div class="flex items-end justify-between gap-2.5">
        <div class="min-w-0 flex flex-col gap-1.5">
            <div class="num text-[22px] sm:text-[26px] font-semibold leading-[1.1] tracking-[-0.025em] wrap-break-word">{{ $value }}</div>
            <div class="flex flex-wrap items-center gap-1.5 text-[12px] text-[var(--cb-faint)]">
                @if($delta)
                    <span class="cb-delta {{ $deltaDown ? 'is-down' : '' }}">{{ $delta }}</span>
                @endif
                @if($sub)
                    <span>{{ $sub }}</span>
                @endif
            </div>
        </div>

        @if($chart !== 'none')
        <div class="hidden sm:flex h-11 w-12 xl:w-[80px] shrink-0 items-end justify-end" aria-hidden="true">
            @if($chart === 'ring')
                <div class="relative w-[46px] h-[46px]">
                    <svg viewBox="0 0 44 44" class="w-full h-full -rotate-90">
                        <circle cx="22" cy="22" r="17" fill="none" stroke="var(--cb-well)" stroke-width="5" />
                        <circle cx="22" cy="22" r="17" fill="none" stroke="var(--cb-c3)" stroke-width="5"
                                stroke-linecap="round"
                                stroke-dasharray="{{ $ringCircumference }}"
                                stroke-dashoffset="{{ $ringOffset }}" />
                    </svg>
                    <b class="absolute inset-0 grid place-items-center text-[11px] font-semibold">{{ round($pct) }}%</b>
                </div>
            @elseif($chart === 'equaliser')
                @php $eqPts = $pts->pad(8, $max * 0.6)->take(8); @endphp
                <div class="flex h-[40px] items-stretch gap-[3px]">
                    @foreach($eqPts as $i => $v)
                        @php $hPct = max(18, round((($v - $min) / $span) * 78 + 18)); @endphp
                        <span class="w-[5px] rounded-[3px] bg-[var(--cb-well)] flex items-end overflow-hidden">
                            <span class="w-full rounded-[3px]"
                                  style="height: {{ $hPct }}%; background: {{ $i === $eqPts->count() - 1 ? 'var(--cb-primary)' : 'var(--cb-c2)' }};"></span>
                        </span>
                    @endforeach
                </div>
            @elseif($chart === 'bars')
                @php $barPts = $pts->take(4); @endphp
                <div class="flex h-[40px] items-stretch gap-[5px]">
                    @foreach($barPts as $i => $v)
                        @php $hPct = max(20, round((($v - $min) / $span) * 75 + 20)); @endphp
                        <span class="w-[12px] rounded-[5px] bg-[var(--cb-well)] flex items-end overflow-hidden">
                            <span class="w-full rounded-[5px]"
                                  style="height: {{ $hPct }}%; background: {{ $i === $barPts->count() - 1 ? 'var(--cb-primary)' : 'var(--cb-c2)' }};"></span>
                        </span>
                    @endforeach
                </div>
            @else
                <svg viewBox="0 0 80 40" class="w-[80px] h-[40px] overflow-visible">
                    <polyline fill="none" stroke="var(--cb-c1)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"
                              points="{{ $sparkLine }}" />
                    <circle cx="{{ $lastCoord[0] }}" cy="{{ $lastCoord[1] }}" r="3.2" fill="var(--cb-surface)" stroke="var(--cb-c1)" stroke-width="2.2" />
                </svg>
            @endif
        </div>
        @endif
    </div>

    @if($href && $moreLabel)
        <a href="{{ $href }}"
           class="inline-flex items-center gap-1 border-t border-dashed border-[var(--cb-line-2)] pt-2.5 text-[12px] font-semibold text-[var(--cb-muted)] underline decoration-[var(--cb-line-2)] underline-offset-[3px] hover:decoration-current">
            {{ $moreLabel }}
        </a>
    @endif
</article>
