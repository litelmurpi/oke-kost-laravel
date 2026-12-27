<x-layouts.owner title="Beranda" :tabs="true">
    @php
        $user = auth()->user();
        $actions = [];
        if ($todo['pending']->isNotEmpty()) {
            $roomsStr = $todo['pending']->map(fn($p) => $p->invoice->contract->room->room_number)->unique()->join(', ');
            $actions[] = [
                'href' => route('owner.verify.index'),
                'icon' => 'receipt',
                'tone' => 'pending',
                'title' => $todo['pending']->count().' bukti bayar perlu dicek',
                'sub' => "Kamar {$roomsStr}",
            ];
        }
        if ($todo['late']->isNotEmpty()) {
            $roomsStr = $todo['late']->map(fn($inv) => $inv->contract->room->room_number)->unique()->join(', ');
            $actions[] = [
                'href' => route('owner.bills.index', ['status' => 'open']),
                'icon' => 'clock',
                'tone' => 'late',
                'title' => $todo['late']->count().' tagihan lewat jatuh tempo',
                'sub' => "Kamar {$roomsStr}".($property->late_fee_enabled ? ' · denda berjalan' : ''),
            ];
        }
        if ($todo['newTickets']->isNotEmpty()) {
            $subTickets = $todo['newTickets']->map(fn($t) => "Kamar {$t->contract->room->room_number} · {$t->title}")->join(' · ');
            $actions[] = [
                'href' => $todo['newTickets']->count() === 1
                    ? route('owner.tickets.show', $todo['newTickets']->first())
                    : route('owner.tickets.index', ['status' => 'new']),
                'icon' => 'message-square',
                'tone' => 'info',
                'title' => $todo['newTickets']->count().' keluhan baru',
                'sub' => $subTickets,
            ];
        }
        foreach ($todo['endRequests'] as $c) {
            $actions[] = [
                'href' => route('owner.rooms.show', $c->room),
                'icon' => 'door-open',
                'tone' => 'info',
                'title' => \App\Support\Format::shortName($c->tenant->name).' ingin selesai sewa',
                'sub' => "Kamar {$c->room->room_number} · keluar ".\App\Support\Format::date($c->planned_end_date),
            ];
        }
        if ($ending->isNotEmpty()) {
            $roomsStr = $ending->map(fn($x) => 'Kamar '.$x['contract']->room->room_number)->join(', ');
            $actions[] = [
                'href' => route('owner.reports'),
                'icon' => 'calendar-clock',
                'tone' => 'info',
                'title' => $ending->count().' kontrak berakhir ≤ 30 hari',
                'sub' => $roomsStr.' · tanyakan perpanjangan',
            ];
        }
        if ($meterProg && $meterProg['remaining'] > 0) {
            $actions[] = [
                'href' => route('owner.meter.index'),
                'icon' => 'zap',
                'tone' => 'ok',
                'title' => 'Catat meter listrik',
                'sub' => $meterProg['remaining'].' kamar lagi untuk '.\App\Support\Format::monthName($month.'-01'),
            ];
        }

        $unseen = $todo['endRequests']->where('end_request_seen', false)->count()
            + $todo['newTickets']->count()
            + $todo['pending']->count();
        $pctCollected = $inc['billed'] > 0 ? min(100, round(($inc['collected'] / $inc['billed']) * 100)) : 0;

        $series = app(\App\Services\ReportService::class)->incomeSeries($property, $today, 6);
        $barItems = collect($series)->map(fn ($row) => [
            'label' => substr(\App\Support\Format::monthName($row['month'].'-01'), 0, 3),
            'value' => $row['collected'],
            'target' => $row['billed'],
            'formatted' => \App\Support\Format::rupiah($row['collected']),
            'targetFormatted' => \App\Support\Format::rupiah($row['billed']),
        ])->all();
        $sparkPoints = collect($series)->pluck('collected')->map(fn ($v) => (int) $v)->all();

        $donutSegments = [
            ['label' => 'Terisi', 'value' => $occ['occupied'], 'color' => 'var(--cb-c1)'],
            ['label' => 'Kosong', 'value' => $occ['vacant'], 'color' => 'var(--cb-c3)'],
            ['label' => 'Perbaikan', 'value' => $occ['maintenance'], 'color' => 'var(--cb-c4)'],
        ];
    @endphp

    <div x-data="{ notifOpen: false }">
        <header class="px-5 pt-5 pb-2 flex items-center gap-3">
            <x-avatar :name="$user->name" />
            <div class="flex-1 min-w-0">
                <div class="text-[12.5px] text-[var(--cb-faint)]">
                    @include('owner.partials.property-switcher', ['properties' => $properties, 'property' => $property])
                </div>
                <h1 class="text-[22px] sm:text-[28px] font-bold tracking-tight truncate">
                    {{ \App\Support\Format::greeting() }}, {{ explode(' ', $user->name)[0] }}
                </h1>
            </div>
            <div class="hidden sm:inline-flex h-[34px] items-center gap-2 rounded-full bg-[var(--cb-mint)] px-3.5 text-[12.5px] font-semibold text-[#14202a] shrink-0">
                <span class="cb-ping relative w-[7px] h-[7px] rounded-full bg-current" aria-hidden="true"></span>
                <span>{{ $occ['occupied'] }}/{{ $occ['total'] }} terisi</span>
            </div>
            <button type="button" @click="notifOpen = true"
                    class="relative w-11 h-11 rounded-full oke-glass !p-0 grid place-items-center hover:scale-105 transition-transform shrink-0"
                    aria-label="Pemberitahuan">
                <x-icon name="bell" class="w-5 h-5" />
                @if($unseen > 0)
                    <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-[var(--cb-down)] text-white text-[10px] font-bold grid place-items-center">{{ $unseen }}</span>
                @endif
            </button>
        </header>

        <main class="px-5 pb-6 flex flex-col gap-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-[13px] text-[var(--cb-faint)]">{{ \App\Support\Format::dateLong($today) }}</p>
                <div class="flex items-center gap-2">
                    <a href="{{ route('owner.rooms.index') }}" class="cb-btn cb-btn-glass cb-btn-sm">Kelola kamar</a>
                    <a href="{{ route('owner.verify.index') }}" class="cb-btn cb-btn-ink cb-btn-sm">Verifikasi bayar</a>
                </div>
            </div>

            {{-- 4 Colored Corbel KPI Tiles --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
                <x-kpi-tile
                    tone="sky"
                    label="Hunian Kamar"
                    :value="round($occ['rate'] * 100).'%'"
                    :sub="$occ['occupied'].' dari '.$occ['total'].' kamar'"
                    chart="bars"
                    :points="[max(1, $occ['vacant']), max(1, $occ['maintenance']), max(1, $occ['occupied'])]"
                    moreLabel="Lihat kamar"
                    :href="route('owner.rooms.index')" />

                <x-kpi-tile
                    tone="mint"
                    label="Terkumpul Bulan Ini"
                    :value="\App\Support\Format::rupiah($inc['collected'])"
                    :sub="$inc['counts']['paid'].' tagihan lunas'"
                    :delta="$pctCollected.'%'"
                    chart="sparkline"
                    :points="$sparkPoints"
                    moreLabel="Lihat laporan"
                    :href="route('owner.reports')" />

                <x-kpi-tile
                    tone="lemon"
                    label="Perlu Tindakan"
                    :value="count($actions).' item'"
                    :sub="$todo['pending']->count().' bukti · '.$todo['newTickets']->count().' keluhan'"
                    chart="ring"
                    :percent="round($occ['rate'] * 100)"
                    moreLabel="Verifikasi sekarang"
                    :href="route('owner.verify.index')" />

                <x-kpi-tile
                    tone="coral"
                    label="Tagihan Telat"
                    :value="$inc['counts']['late'].' telat'"
                    :sub="$upcoming->count().' jatuh tempo ≤ '.$property->reminder_days.'h'"
                    :delta="$inc['counts']['late'] ? $inc['counts']['late'].' perlu dicek' : 'Aman'"
                    :deltaDown="$inc['counts']['late'] > 0"
                    chart="equaliser"
                    :points="[max(1, $inc['counts']['paid']), max(1, $inc['counts']['pending']), max(1, $inc['counts']['due']), max(1, $upcoming->count()), max(1, $inc['counts']['late'])]"
                    moreLabel="Lihat tagihan"
                    :href="route('owner.bills.index', ['status' => 'open'])" />
            </div>

            {{-- Hero Gauge + Monthly Revenue Chart --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
                <x-gauge-hero
                    class="lg:col-span-5"
                    :eyebrow="'Performa '.\App\Support\Format::monthName($month.'-01')"
                    :title="\App\Support\Format::rupiah($inc['collected'])"
                    :subtitle="'dari '.\App\Support\Format::rupiah($inc['billed']).' total tagihan bulan ini'"
                    :percent="$pctCollected"
                    gaugeLabel="Terkumpul"
                    :badge="$property->name">
                    <div class="flex flex-wrap gap-1.5 text-[11.5px]">
                        <span class="px-2.5 py-1 rounded-full bg-white/12"><b>{{ $inc['counts']['paid'] }}</b> lunas</span>
                        <span class="px-2.5 py-1 rounded-full bg-white/12"><b>{{ $inc['counts']['pending'] }}</b> dicek</span>
                        <span class="px-2.5 py-1 rounded-full bg-white/12"><b>{{ $inc['counts']['due'] }}</b> belum</span>
                        <span class="px-2.5 py-1 rounded-full {{ $inc['counts']['late'] ? 'bg-[#f6b4a3]/30 font-semibold' : 'bg-white/12' }}"><b>{{ $inc['counts']['late'] }}</b> telat</span>
                    </div>
                </x-gauge-hero>

                <x-bar-chart
                    class="lg:col-span-7"
                    title="Pemasukan 6 bulan terakhir"
                    subtitle="Arahkan kursor atau ketuk bulan untuk detail tagihan"
                    :items="$barItems" />
            </div>

            {{-- Donut + Action Queue + Upcoming Due --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                <x-donut-chart
                    class="lg:col-span-5"
                    title="Status kamar"
                    subtitle="Distribusi hunian saat ini"
                    centerLabel="Total kamar"
                    :segments="$donutSegments" />

                <div class="lg:col-span-7 flex flex-col gap-5">
                    <x-section title="Perlu tindakan">
                        @if(count($actions))
                            <x-card flush>
                                <x-list>
                                    @foreach($actions as $a)
                                        <x-list-row :href="$a['href']" :title="$a['title']" :subtitle="$a['sub']">
                                            <x-slot:leading>
                                                <x-icon-tile :icon="$a['icon']" :tone="$a['tone']" />
                                            </x-slot:leading>
                                        </x-list-row>
                                    @endforeach
                                </x-list>
                            </x-card>
                        @else
                            <x-card>
                                <div class="flex gap-3 items-center">
                                    <x-icon-tile icon="circle-check" tone="ok" />
                                    <div>
                                        <p class="font-semibold text-[15px]">Semua beres</p>
                                        <p class="text-[13px] text-[var(--cb-faint)]">Tidak ada bukti, tunggakan, atau keluhan yang menunggu.</p>
                                    </div>
                                </div>
                            </x-card>
                        @endif
                    </x-section>

                    <x-section
                        :title="'Jatuh tempo '.$property->reminder_days.' hari ke depan'"
                        :description="$upcoming->isNotEmpty() ? 'Tagihan sudah terbit dan bisa dilihat penghuni.' : null"
                        :actionLabel="$upcoming->isNotEmpty() ? 'Semua tagihan' : null"
                        :actionHref="route('owner.bills.index')">
                        @if($upcoming->isNotEmpty())
                            <x-card flush>
                                <x-list>
                                    @foreach($upcoming->take(5) as $inv)
                                        @php
                                            $rel = \App\Support\Format::relativeDue($inv->due_date, $today);
                                            $tot = app(\App\Services\BillingService::class)->total($inv, $property, $today);
                                        @endphp
                                        <x-list-row
                                            :href="route('owner.bills.show', $inv)"
                                            :title="\App\Support\Format::shortName($inv->contract->tenant->name)"
                                            :subtitle="\App\Support\Format::dateShort($inv->due_date).' · '.$rel['label']">
                                            <x-slot:leading>
                                                <span class="w-9 h-9 rounded-[10px] grid place-items-center cb-well num font-semibold text-[14px] shrink-0">{{ $inv->contract->room->room_number }}</span>
                                            </x-slot:leading>
                                            <x-slot:trailing>
                                                <x-money :value="$tot" size="sm" />
                                            </x-slot:trailing>
                                        </x-list-row>
                                    @endforeach
                                </x-list>
                            </x-card>
                        @else
                            <x-card>
                                <p class="text-[13px] text-[var(--cb-faint)]">Tidak ada tagihan yang jatuh tempo dalam {{ $property->reminder_days }} hari ke depan.</p>
                            </x-card>
                        @endif
                    </x-section>
                </div>
            </div>
        </main>

        {{-- Corbel Floating Side Sheet Pemberitahuan --}}
        <x-sheet openVar="notifOpen" title="Pemberitahuan" subtitle="Hal yang butuh perhatianmu hari ini.">
            @if(count($actions))
                <x-list>
                    @foreach($actions as $a)
                        <x-list-row :href="$a['href']" :title="$a['title']" :subtitle="$a['sub']">
                            <x-slot:leading>
                                <x-icon-tile :icon="$a['icon']" :tone="$a['tone']" />
                            </x-slot:leading>
                        </x-list-row>
                    @endforeach
                </x-list>
            @else
                <div class="py-4 flex items-center gap-3">
                    <x-icon-tile icon="calendar-clock" />
                    <p class="text-[14px] text-[var(--cb-faint)]">Tidak ada pemberitahuan baru.</p>
                </div>
            @endif
        </x-sheet>
    </div>
</x-layouts.owner>
