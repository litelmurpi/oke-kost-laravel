<x-layouts.owner title="Laporan">
    @php
        $max = max(1, collect($series)->max('billed'));
        $totalCollected = collect($series)->sum('collected');
        $current = end($series);
        $occTotal = max(1, $occ['total']);
    @endphp
    <x-top-bar :back="route('owner.more')" title="Laporan">
        <x-slot:actions>
            <div class="text-[12.5px]">@include('owner.partials.property-switcher', ['properties' => $properties, 'property' => $property])</div>
        </x-slot:actions>
    </x-top-bar>

    <main class="px-5 py-4 flex flex-col gap-5">
        <x-card flush>
            <div class="grid grid-cols-2 divide-x divide-[var(--divider)] p-4">
                <div class="pr-3">
                    <span class="num text-[26px] font-semibold block">{{ round($occ['rate'] * 100) }}%</span>
                    <span class="text-[12.5px] text-[var(--text-3)]">Tingkat hunian</span>
                </div>
                <div class="pl-4">
                    <span class="num text-[26px] font-semibold block">{{ $onTime === null ? '–' : round($onTime * 100).'%' }}</span>
                    <span class="text-[12.5px] text-[var(--text-3)]">Lunas tepat waktu</span>
                </div>
            </div>
            <div class="px-4 py-3 border-t border-[var(--divider)] flex flex-col gap-2">
                <div class="h-2.5 rounded-full overflow-hidden flex bg-[var(--surface-sunken)]">
                    @if($occ['occupied'] > 0)<span style="width: {{ ($occ['occupied'] / $occTotal) * 100 }}%; background: var(--accent);"></span>@endif
                    @if($occ['vacant'] > 0)<span style="width: {{ ($occ['vacant'] / $occTotal) * 100 }}%; background: #D8D0C1;"></span>@endif
                    @if($occ['maintenance'] > 0)<span style="width: {{ ($occ['maintenance'] / $occTotal) * 100 }}%; background: var(--late);"></span>@endif
                </div>
                <div class="flex flex-wrap gap-3 text-[12px] text-[var(--text-2)]">
                    <span><b>{{ $occ['occupied'] }}</b> terisi</span>
                    <span><b>{{ $occ['vacant'] }}</b> kosong</span>
                    <span><b>{{ $occ['maintenance'] }}</b> perbaikan</span>
                </div>
            </div>
        </x-card>

        <x-section title="Pendapatan 6 bulan" :description="'Terkumpul '.\App\Support\Format::rupiah($totalCollected).' (tidak termasuk deposit). Batang hijau = terkumpul, abu = ditagihkan.'">
            <x-card>
                <div class="grid grid-cols-6 gap-2 items-end h-40 pt-4">
                    @foreach($series as $x)
                        @php
                            $bPct = round(($x['billed'] / $max) * 100);
                            $cPct = round(($x['collected'] / $max) * 100);
                            $mShort = explode(' ', \App\Support\Format::monthShort($x['month'].'-01'))[0];
                            $isNow = $x['month'] === $today->format('Y-m');
                        @endphp
                        <div class="flex flex-col items-center gap-1 h-full">
                            <span class="text-[10.5px] tabular text-[var(--text-3)]">{{ $x['collected'] ? str_replace('Rp', '', \App\Support\Format::rupiahShort($x['collected'])) : '–' }}</span>
                            <div class="w-full flex-1 flex items-end justify-center gap-1">
                                <span class="w-2.5 rounded-t bg-[#D8D0C1]" style="height: {{ $bPct }}%"></span>
                                <span class="w-2.5 rounded-t bg-[var(--accent)]" style="height: {{ $cPct }}%"></span>
                            </div>
                            <span class="text-[11px] {{ $isNow ? 'font-bold text-[var(--accent-text)]' : 'text-[var(--text-3)]' }}">{{ $mShort }}</span>
                        </div>
                    @endforeach
                </div>
            </x-card>

            <x-card>
                <x-desc-list :items="[
                    ['label' => 'Ditagihkan '.\App\Support\Format::monthShort($current['month'].'-01'), 'value' => \App\Support\Format::rupiah($current['billed'])],
                    ['label' => 'Terkumpul', 'value' => \App\Support\Format::rupiah($current['collected'])],
                    [
                        'label' => 'Belum terkumpul',
                        'hint' => $current['counts']['pending'].' dicek · '.$current['counts']['due'].' belum bayar · '.$current['counts']['late'].' terlambat',
                        'value' => \App\Support\Format::rupiah($current['outstanding']),
                        'variant' => $current['outstanding'] ? 'late' : null,
                    ],
                ]" />
            </x-card>
        </x-section>

        <x-section title="Kamar belum terisi" :description="$notOccupied->isNotEmpty() ? null : 'Semua kamar terisi.'">
            @if($notOccupied->isNotEmpty())
                <x-card flush>
                    <x-list>
                        @foreach($notOccupied as $r)
                            <x-list-row
                                :href="route('owner.rooms.show', $r)"
                                :title="$r->status === 'maintenance' ? 'Perbaikan' : 'Kosong'"
                                :subtitle="$r->status === 'maintenance' ? $r->maintenance_note.' · sejak '.\App\Support\Format::date($r->maintenance_since) : \App\Support\Format::rupiah($r->rent).'/bulan'">
                                <x-slot:leading>
                                    <span class="w-9 h-9 rounded-[10px] grid place-items-center bg-[var(--surface-sunken)] num font-semibold text-[14px]">{{ $r->room_number }}</span>
                                </x-slot:leading>
                                <x-slot:trailing>
                                    <x-badge :tone="$r->status === 'maintenance' ? 'late' : 'neutral'">
                                        {{ \App\Services\RoomService::STATUS_LABELS[$r->status] }}
                                    </x-badge>
                                </x-slot:trailing>
                            </x-list-row>
                        @endforeach
                    </x-list>
                </x-card>
            @endif
        </x-section>

        <x-section title="Kontrak berakhir ≤ 45 hari" :description="$ending->isNotEmpty() ? 'Tanyakan rencana perpanjangan lebih awal agar kamar tidak kosong.' : 'Tidak ada kontrak yang segera berakhir.'">
            @if($ending->isNotEmpty())
                <x-card flush>
                    <x-list>
                        @foreach($ending as $item)
                            @php $c = $item['contract']; $end = $item['end']; @endphp
                            <x-list-row
                                :href="route('owner.rooms.show', $c->room)"
                                :title="\App\Support\Format::shortName($c->tenant->name)"
                                :subtitle="'Berakhir '.\App\Support\Format::date($end)">
                                <x-slot:leading>
                                    <span class="w-9 h-9 rounded-[10px] grid place-items-center bg-[var(--surface-sunken)] num font-semibold text-[14px]">{{ $c->room->room_number }}</span>
                                </x-slot:leading>
                                <x-slot:trailing>
                                    @if($c->end_requested_at)
                                        <x-badge tone="info">Ajukan keluar</x-badge>
                                    @elseif($end->lt($today))
                                        <x-badge tone="late">Lewat</x-badge>
                                    @endif
                                </x-slot:trailing>
                            </x-list-row>
                        @endforeach
                    </x-list>
                </x-card>
            @endif
        </x-section>
    </main>
</x-layouts.owner>
