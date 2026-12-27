@props([
    'title',
    'subtitle' => null,
    'items' => [],
])

@php
    $collection = collect($items)->values();
    $maxVal = max(1, (int) $collection->max(fn ($i) => max($i['value'] ?? 0, $i['target'] ?? 0)));
    $avgVal = $collection->count() > 0 ? round($collection->avg(fn ($i) => (int) ($i['value'] ?? 0))) : 0;
    $avgPct = min(92, max(8, round(($avgVal / $maxVal) * 100)));
    $defaultIdx = max(0, $collection->count() - 1);
@endphp

<div {{ $attributes->merge(['class' => 'cb-pane flex flex-col gap-4']) }}
     x-data="{
        active: {{ $defaultIdx }},
        items: @js($collection->all())
     }">
    <div class="flex items-start justify-between gap-3 flex-wrap">
        <div>
            <h2 class="text-[15px] font-semibold text-[var(--cb-text)]">{{ $title }}</h2>
            @if($subtitle)
                <p class="text-[12.5px] text-[var(--cb-faint)] mt-0.5">{{ $subtitle }}</p>
            @endif
        </div>
        <template x-if="items.length > 0 && items[active]">
            <div class="cb-tip rounded-[12px] px-3 py-1.5 text-right shrink-0">
                <span class="block text-[10.5px] font-semibold uppercase tracking-wider opacity-75" x-text="items[active].label"></span>
                <span class="num text-[14px] font-semibold block leading-tight" x-text="items[active].formatted ?? items[active].value"></span>
                <span class="block text-[10.5px] opacity-75" x-show="items[active].targetFormatted" x-text="'dari ' + (items[active].targetFormatted ?? '')"></span>
            </div>
        </template>
    </div>

    @if($collection->isNotEmpty())
        <div class="relative pt-5 pb-1">
            {{-- Dashed average line --}}
            @if($avgVal > 0)
                <div class="pointer-events-none absolute inset-x-0 z-10 border-t-[1.5px] border-dashed border-[var(--cb-c4)]"
                     style="bottom: calc(28px + {{ $avgPct }}% * 0.72)">
                    <span class="absolute -top-5 right-0 rounded-md bg-[var(--cb-sea-soft)] px-1.5 py-px text-[10.5px] font-semibold text-[var(--cb-sea)]">
                        rata-rata
                    </span>
                </div>
            @endif

            <div class="grid gap-2 items-end h-[168px]" style="grid-template-columns: repeat({{ $collection->count() }}, minmax(0, 1fr));">
                @foreach($collection as $idx => $item)
                    @php
                        $val = (int) ($item['value'] ?? 0);
                        $target = (int) ($item['target'] ?? $val);
                        $valPct = max(8, round(($val / $maxVal) * 100));
                        $targetPct = max($valPct, round(($target / $maxVal) * 100));
                    @endphp
                    <button type="button"
                            @mouseenter="active = {{ $idx }}"
                            @focus="active = {{ $idx }}"
                            @click="active = {{ $idx }}"
                            class="group flex flex-col items-center gap-2 h-full justify-end focus:outline-none">
                        <div class="relative w-full max-w-[32px] h-[132px] flex items-end justify-center">
                            {{-- Hatched target track --}}
                            @if($target > $val)
                                <div class="cb-hatch-fc absolute inset-x-0 bottom-0 rounded-full transition-all duration-200"
                                     style="height: {{ $targetPct }}%"></div>
                            @endif
                            {{-- Hatched bar or Active Gliding Lens --}}
                            <div class="relative w-full rounded-full transition-all duration-200 overflow-hidden"
                                 style="height: {{ $valPct }}%"
                                 :class="active === {{ $idx }} ? 'cb-lens' : 'cb-hatch group-hover:opacity-90'">
                                <span x-show="active === {{ $idx }}"
                                      class="absolute left-1/2 top-[6px] -ml-[4px] w-2 h-2 rounded-full bg-white shadow-[0_0_0_3px_rgba(255,255,255,0.32)]"
                                      aria-hidden="true"></span>
                            </div>
                        </div>
                        <span class="text-[11px] font-semibold truncate max-w-full transition-colors"
                              :class="active === {{ $idx }} ? 'text-[var(--cb-text)]' : 'text-[var(--cb-faint)]'">
                            {{ $item['label'] }}
                        </span>
                    </button>
                @endforeach
            </div>
        </div>
    @else
        <p class="text-[13px] text-[var(--cb-faint)] py-6 text-center">Belum ada data grafik.</p>
    @endif
</div>
