<x-layouts.admin title="Ringkasan" :tabs="true">
    @php
        $occRate = $sum['rooms'] > 0 ? round(($sum['occupied'] / $sum['rooms']) * 100) : 0;
        $attentionCount = $sum['overdue']->count() + $sum['trialsEnding']->count();
        $retentionPct = $sum['retention'] === null ? 0 : round($sum['retention'] * 100);

        $planColors = ['var(--cb-c1)', 'var(--cb-c3)', 'var(--cb-c5)', 'var(--cb-c4)', 'var(--cb-c2)'];
        $planBars = collect($sum['byPlan'])->values()->map(fn ($row) => [
            'label' => $row['plan']->name,
            'value' => $row['count'],
            'target' => max(1, $sum['activeOwners']),
            'formatted' => $row['count'].' pemilik',
            'targetFormatted' => $sum['activeOwners'].' total aktif',
        ])->all();

        $planDonut = collect($sum['byPlan'])->values()->map(fn ($row, $idx) => [
            'label' => $row['plan']->name,
            'value' => $row['count'],
            'color' => $planColors[$idx % count($planColors)],
        ])->all();
    @endphp

    <x-page-hero eyebrow="Admin OkeKost" title="Ringkasan" />

    <main class="px-5 pb-8 flex flex-col gap-5">
        {{-- 4 Colored Corbel KPI Tiles --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            <x-kpi-tile
                tone="sky"
                label="Pemilik Aktif"
                :value="$sum['activeOwners']"
                sub="Terdaftar & aktif"
                chart="sparkline"
                :points="[2, 3, 4, max(1, $sum['activeOwners'] - 1), max(1, $sum['activeOwners'])]"
                moreLabel="Daftar pemilik"
                :href="route('admin.owners.index')" />

            <x-kpi-tile
                tone="mint"
                label="Kamar Terkelola"
                :value="\App\Support\Format::number($sum['rooms'])"
                :sub="\App\Support\Format::number($sum['occupied']).' terisi'"
                :delta="$occRate.'%'"
                chart="ring"
                :percent="$occRate"
                moreLabel="Lihat semua"
                :href="route('admin.owners.index')" />

            <x-kpi-tile
                tone="lemon"
                label="Retensi"
                :value="$sum['retention'] === null ? '–' : $retentionPct.'%'"
                sub="Keberlanjutan pemilik"
                chart="ring"
                :percent="$retentionPct"
                moreLabel="Atur paket"
                :href="route('admin.plans.index')" />

            <x-kpi-tile
                tone="coral"
                label="Perlu Perhatian"
                :value="$attentionCount.' pemilik'"
                :sub="$sum['overdue']->count().' lewat bayar · '.$sum['trialsEnding']->count().' uji coba'"
                :deltaDown="$attentionCount > 0"
                chart="equaliser"
                :points="[1, 2, max(1, $sum['overdue']->count()), max(1, $sum['trialsEnding']->count())]"
                moreLabel="Tindak lanjuti"
                :href="route('admin.owners.index', ['status' => 'overdue'])" />
        </div>

        {{-- Hero Gauge + Bar Chart --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            <x-gauge-hero
                class="lg:col-span-5"
                eyebrow="Kesehatan Platform"
                :title="$sum['revenue'] === null ? \App\Support\Format::number($sum['occupied']).' kamar terisi' : \App\Support\Format::rupiah($sum['revenue'])"
                :subtitle="$sum['revenue'] === null ? 'Perkiraan pendapatan bulanan muncul setelah harga paket ditetapkan.' : 'Perkiraan pendapatan langganan bulan ini dari '.\App\Support\Format::number($sum['occupied']).' kamar terisi.'"
                :percent="$occRate"
                gaugeLabel="Okupansi"
                :badge="\App\Support\Format::dateLong($today)">
                <div class="flex flex-wrap gap-1.5 text-[11.5px]">
                    <span class="px-2.5 py-1 rounded-full bg-white/12"><b>{{ $sum['activeOwners'] }}</b> pemilik aktif</span>
                    <span class="px-2.5 py-1 rounded-full bg-white/12"><b>{{ \App\Support\Format::number($sum['rooms']) }}</b> total kamar</span>
                    @if($attentionCount > 0)
                        <span class="px-2.5 py-1 rounded-full bg-[#f6b4a3]/30 font-semibold"><b>{{ $attentionCount }}</b> perhatian</span>
                    @endif
                </div>
            </x-gauge-hero>

            <x-bar-chart
                class="lg:col-span-7"
                title="Pemilik per paket"
                subtitle="Perbandingan jumlah pemilik di tiap tier"
                :items="$planBars" />
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
            <x-donut-chart
                class="lg:col-span-5"
                title="Sebaran paket langganan"
                subtitle="Proporsi pemilik aktif"
                centerLabel="Pemilik"
                :segments="$planDonut" />

            <div class="lg:col-span-7 flex flex-col gap-5">
                <x-section title="Perlu perhatian">
                    @if($sum['overdue']->isNotEmpty() || $sum['trialsEnding']->isNotEmpty())
                        <x-card flush>
                            <x-list>
                                @foreach($sum['overdue'] as $o)
                                    <x-list-row
                                        :href="route('admin.owners.show', $o)"
                                        :title="$o->business_name"
                                        :subtitle="$o->is_active ? 'Lewat bayar langganan' : 'Lewat bayar · dinonaktifkan'">
                                        <x-slot:leading><x-icon-tile icon="circle-alert" tone="late" /></x-slot:leading>
                                    </x-list-row>
                                @endforeach
                                @foreach($sum['trialsEnding'] as $o)
                                    <x-list-row
                                        :href="route('admin.owners.show', $o)"
                                        :title="$o->business_name"
                                        :subtitle="'Masa coba habis '.\App\Support\Format::date($o->trial_ends_at).' · '.\App\Support\Format::relativeDue($o->trial_ends_at, $today)['label']">
                                        <x-slot:leading><x-icon-tile icon="alarm-clock" tone="pending" /></x-slot:leading>
                                    </x-list-row>
                                @endforeach
                            </x-list>
                        </x-card>
                    @else
                        <x-card>
                            <p class="text-[13px] text-[var(--cb-faint)]">Tidak ada pemilik yang lewat bayar atau masa cobanya hampir habis.</p>
                        </x-card>
                    @endif
                </x-section>

                <x-section title="Sebaran paket" actionLabel="Atur paket" :actionHref="route('admin.plans.index')">
                    <x-card flush>
                        <x-list>
                            @foreach($sum['byPlan'] as $row)
                                @php $p = $row['plan']; @endphp
                                <x-list-row
                                    :href="route('admin.plans.index')"
                                    :title="$p->name"
                                    :subtitle="$p->min_rooms.'–'.$p->max_rooms.' kamar · '.($p->price_per_occupied_room === null ? 'harga belum ditetapkan' : \App\Support\Format::rupiah($p->price_per_occupied_room).'/kamar terisi')">
                                    <x-slot:trailing>
                                        <span class="tabular font-semibold text-[var(--cb-text)]">{{ $row['count'] }} pemilik</span>
                                    </x-slot:trailing>
                                </x-list-row>
                            @endforeach
                        </x-list>
                    </x-card>
                </x-section>
            </div>
        </div>
    </main>
</x-layouts.admin>
