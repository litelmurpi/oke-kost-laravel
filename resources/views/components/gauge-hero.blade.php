@props([
    'eyebrow' => null,
    'title',
    'subtitle' => null,
    'percent' => 0,
    'gaugeLabel' => 'Terkumpul',
    'badge' => null,
    'delta' => null,
])

@php
    $pct = max(0, min(100, (float) $percent));
    $r = 90;
    $arcLen = round(pi() * $r, 2);
    $offset = round($arcLen * (1 - $pct / 100), 2);
    $angle = pi() - ($pct / 100) * pi();
    $kx = round(120 + $r * cos($angle), 2);
    $ky = round(125 - $r * sin($angle), 2);

    $ticks = 31;
    $litCount = $pct > 0.5 ? (int) round(($pct / 100) * ($ticks - 1)) : -1;
    $tickLines = [];
    for ($i = 0; $i < $ticks; $i++) {
        $a = pi() - ($i / ($ticks - 1)) * pi();
        $r1 = 104;
        $r2 = $i % 5 === 0 ? 113 : 109;
        $tickLines[] = [
            'x1' => round(120 + $r1 * cos($a), 2),
            'y1' => round(125 - $r1 * sin($a), 2),
            'x2' => round(120 + $r2 * cos($a), 2),
            'y2' => round(125 - $r2 * sin($a), 2),
            'lit' => $i <= $litCount,
        ];
    }
    $gradId = 'cbGaugeGrad_'.substr(md5((string) $title.$pct), 0, 6);
@endphp

<section {{ $attributes->merge(['class' => 'cb-ocean p-5 sm:p-6 flex flex-col justify-between gap-4']) }}>
    <div class="flex items-center justify-between gap-2 flex-wrap">
        @if($eyebrow)
            <h2 class="text-[14.5px] font-semibold text-[var(--cb-text)]">{{ $eyebrow }}</h2>
        @endif
        @if($badge)
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-white/12 text-[var(--cb-text)]">{{ $badge }}</span>
        @endif
    </div>

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-5">
        <div class="flex-1 min-w-0">
            <div class="num text-[28px] sm:text-[32px] font-semibold leading-tight text-[var(--cb-text)] tracking-tight">
                {{ $title }}
            </div>
            @if($subtitle)
                <p class="text-[13px] text-[var(--cb-muted)] mt-1.5 leading-relaxed">{{ $subtitle }}</p>
            @endif
            @if(trim($slot) !== '')
                <div class="mt-4">
                    {{ $slot }}
                </div>
            @endif
        </div>

        {{-- Corbel 31-Tick Semi-Circular SVG Gauge with Knob --}}
        <div class="relative mx-auto md:mx-0 w-full max-w-[260px] shrink-0">
            <svg viewBox="0 0 240 138" class="block w-full h-auto overflow-visible" role="img" aria-label="{{ $gaugeLabel }} {{ round($pct) }}%">
                <defs>
                    <linearGradient id="{{ $gradId }}" x1="0%" y1="0%" x2="100%" y2="0%">
                        <stop offset="0%" style="stop-color: var(--cb-c2)" />
                        <stop offset="55%" style="stop-color: var(--cb-c1)" />
                        <stop offset="100%" style="stop-color: var(--cb-c4)" />
                    </linearGradient>
                </defs>
                <g>
                    @foreach($tickLines as $t)
                        <line x1="{{ $t['x1'] }}" y1="{{ $t['y1'] }}" x2="{{ $t['x2'] }}" y2="{{ $t['y2'] }}"
                              stroke="var(--cb-primary)" stroke-width="2" stroke-linecap="round"
                              style="opacity: {{ $t['lit'] ? '0.88' : '0.16' }}" />
                    @endforeach
                </g>
                <path d="M 30 125 A 90 90 0 0 1 210 125" fill="none" stroke="var(--cb-well)" stroke-width="15" stroke-linecap="round" />
                <path d="M 30 125 A 90 90 0 0 1 210 125" fill="none" stroke="url(#{{ $gradId }})" stroke-width="15" stroke-linecap="round"
                      stroke-dasharray="{{ $arcLen }}" stroke-dashoffset="{{ $offset }}" />
                <circle cx="{{ $kx }}" cy="{{ $ky }}" r="9.5" fill="var(--cb-surface)" stroke="var(--cb-primary)" stroke-width="3" />
                <circle cx="{{ $kx }}" cy="{{ $ky }}" r="3.8" fill="var(--cb-primary)" />
            </svg>
            <div class="absolute inset-x-0 bottom-0 flex flex-col items-center">
                <div class="flex items-center gap-1.5">
                    <b class="num text-[32px] font-semibold leading-none text-[var(--cb-text)]">{{ round($pct) }}<span class="text-[16px] opacity-75">%</span></b>
                    @if($delta)
                        <span class="cb-delta">{{ $delta }}</span>
                    @endif
                </div>
                <small class="text-[11.5px] text-[var(--cb-faint)] mt-0.5">{{ $gaugeLabel }}</small>
            </div>
        </div>
    </div>
</section>
