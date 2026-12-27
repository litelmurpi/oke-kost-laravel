<x-layouts.owner title="Laporan">
    @php
        $totalCollected = collect($series)->sum('collected');
        $current = end($series);
        $barItems = collect($series)->map(fn ($x) => [
            'label' => explode(' ', \App\Support\Format::monthShort($x['month'].'-01'))[0],
            'value' => $x['collected'],
            'target' => $x['billed'],
            'formatted' => \App\Support\Format::rupiah($x['collected']),
            'targetFormatted' => \App\Support\Format::rupiah($x['billed']),
        ])->all();
        $donutSegments = [
            ['label' => 'Terisi', 'value' => $occ['occupied'], 'color' => 'var(--cb-c1)'],
            ['label' => 'Kosong', 'value' => $occ['vacant'], 'color' => 'var(--cb-c3)'],
            ['label' => 'Perbaikan', 'value' => $occ['maintenance'], 'color' => 'var(--cb-c4)'],
        ];
    @endphp
    <x-top-bar :back="route('owner.more')" title="Laporan">
        <x-slot:actions>
            <div class="text-[12.5px]">@include('owner.partials.property-switcher', ['properties' => $properties, 'property' => $property])</div>
        </x-slot:actions>
    </x-top-bar>

    <main class="px-5 py-5 flex flex-col gap-5">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            <x-kpi-tile
                tone="sky"
                label="Tingkat Hunian"
                :value="round($occ['rate'] * 100).'%'"
                :sub="$occ['occupied'].' dari '.$occ['total'].' kamar'"
                chart="ring"
                :percent="round($occ['rate'] * 100)" />

            <x-kpi-tile
                tone="mint"
                label="Lunas Tepat Waktu"
                :value="$onTime === null ? '–' : round($onTime * 100).'%'"
                sub="Ketepatan bayar"
                chart="ring"
                :percent="$onTime === null ? 0 : round($onTime * 100)" />

            <x-kpi-tile
                tone="lemon"
                label="Terkumpul 6 Bulan"
                :value="\App\Support\Format::rupiahShort($totalCollected)"
                sub="Di luar deposit"
                chart="sparkline"
                :points="collect($series)->pluck('collected')->all()" />

            <x-kpi-tile
                tone="coral"
                label="Belum Terkumpul"
                :value="\App\Support\Format::rupiahShort($current['outstanding'])"
                :sub="$current['counts']['late'].' terlambat bulan ini'"
                :deltaDown="$current['outstanding'] > 0"
                chart="bars"
                :points="[max(1, $current['counts']['paid']), max(1, $current['counts']['pending']), max(1, $current['counts']['due']), max(1, $current['counts']['late'])]" />
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            <x-bar-chart
                class="lg:col-span-7"
                title="Pendapatan 6 bulan"
                :subtitle="'Terkumpul '.\App\Support\Format::rupiah($totalCollected).' (tidak termasuk deposit)'"
                :items="$barItems" />

            <x-donut-chart
                class="lg:col-span-5"
                title="Status kamar"
                subtitle="Sebaran hunian properti"
                centerLabel="Kamar"
                :segments="$donutSegments" />
        </div>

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

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 items-start">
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
                                        <span class="w-9 h-9 rounded-[10px] grid place-items-center cb-well num font-semibold text-[14px]">{{ $r->room_number }}</span>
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
                                        <span class="w-9 h-9 rounded-[10px] grid place-items-center cb-well num font-semibold text-[14px]">{{ $c->room->room_number }}</span>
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
        </div>
    </main>
</x-layouts.owner>
