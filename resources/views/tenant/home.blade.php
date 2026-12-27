<x-layouts.tenant title="Tagihan" :tabs="true">
    @php
        $tenantInvoices = $tenant
            ? \App\Models\Invoice::whereHas('contract', fn ($q) => $q->where('tenant_id', $tenant->id))
                ->where('status', '!=', 'void')
                ->with(['items', 'payments', 'contract.room.property'])
                ->orderBy('due_date')
                ->get()
            : collect();

        $paidInvoices = $tenantInvoices->where('status', 'paid');
        $paidCount = $paidInvoices->count();
        $totalInvCount = $tenantInvoices->count();
        $paidRate = $totalInvCount > 0 ? round(($paidCount / $totalInvCount) * 100) : 100;

        $curTotal = ($cur && $property) ? $billing->total($cur, $property, $today) : 0;
        $daysLeft = null;
        $contractPct = 100;
        if ($contract) {
            $end = $schedule->contractEnd($contract);
            $phase = $schedule->contractPhase($contract, $today);
            $daysLeft = $schedule->daysBetween($today, $end);
            $totalDays = max(1, $schedule->daysBetween($contract->start_date, $end));
            $elapsed = max(0, $schedule->daysBetween($contract->start_date, $today));
            $contractPct = min(100, max(0, round(($elapsed / $totalDays) * 100)));
        }

        $barItems = $tenantInvoices->take(-6)->values()->map(function ($inv) use ($billing, $today) {
            $prop = $inv->contract->room->property;
            $tot = $billing->total($inv, $prop, $today);
            $paid = $inv->status === 'paid' ? $tot : 0;
            return [
                'label' => substr(\App\Support\Format::monthName($inv->due_date->format('Y-m-01')), 0, 3),
                'value' => $paid > 0 ? $paid : $tot,
                'target' => $tot,
                'formatted' => \App\Support\Format::rupiah($tot),
                'targetFormatted' => $inv->status === 'paid' ? 'Lunas' : 'Belum lunas',
            ];
        })->all();

        $donutSegments = [
            ['label' => 'Lunas', 'value' => $paidCount, 'color' => 'var(--cb-c3)'],
            ['label' => 'Menunggu cek', 'value' => $curState === 'pending' ? 1 : 0, 'color' => 'var(--cb-c5)'],
            ['label' => 'Belum bayar', 'value' => max(0, $openCount - ($curState === 'pending' ? 1 : 0)), 'color' => 'var(--cb-c4)'],
        ];
    @endphp

    <header class="px-5 pt-5 pb-2 flex items-center gap-3">
        <x-avatar :name="$user->name" />
        <div class="min-w-0 flex-1">
            <small class="block text-[12.5px] text-[var(--cb-faint)]">
                {{ $room && $property ? "Kamar {$room->room_number} · {$property->name}" : 'Tidak ada sewa aktif' }}
            </small>
            <h1 class="text-[22px] sm:text-[26px] font-bold tracking-tight truncate">
                {{ \App\Support\Format::greeting() }}, {{ explode(' ', $user->name)[0] }}
            </h1>
        </div>
    </header>

    <main class="px-5 pb-8 flex flex-col gap-5 flex-1">
        @if(! $contract)
            <x-empty-state icon="door-open" title="Sewa sudah selesai" description="Riwayat tagihan dan pembayaranmu tetap bisa dilihat di tab Riwayat.">
                <x-slot:action>
                    <a href="{{ route('tenant.history') }}" class="oke-btn oke-btn-secondary">Lihat riwayat</a>
                </x-slot:action>
            </x-empty-state>
        @else
            {{-- 4 Colored Corbel KPI Tiles --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
                <x-kpi-tile
                    tone="sky"
                    label="Kamar Aktif"
                    :value="'Kamar '.($room->room_number ?? '–')"
                    :sub="$property->name ?? 'Kos'"
                    chart="ring"
                    :percent="$contractPct"
                    moreLabel="Info sewa"
                    :href="route('tenant.account')" />

                <x-kpi-tile
                    tone="mint"
                    label="Tagihan Lunas"
                    :value="$paidCount.' dari '.$totalInvCount"
                    :delta="$paidRate.'%'"
                    chart="sparkline"
                    :points="[40, 55, 65, 80, 90, max(20, $paidRate)]"
                    moreLabel="Lihat riwayat"
                    :href="route('tenant.history')" />

                <x-kpi-tile
                    tone="lemon"
                    label="Keluhan Aktif"
                    :value="$tickets->count().' laporan'"
                    :sub="$tickets->isNotEmpty() ? 'Sedang diproses' : 'Tidak ada keluhan'"
                    chart="bars"
                    :points="[1, 2, max(1, $tickets->count()), max(1, $tickets->count() + 1)]"
                    moreLabel="Buka keluhan"
                    :href="route('tenant.tickets.index')" />

                <x-kpi-tile
                    tone="coral"
                    :label="$cur ? 'Tagihan Terbuka' : 'Sisa Kontrak'"
                    :value="$cur ? $openCount.' tagihan' : (($daysLeft ?? 0).' hari')"
                    :sub="$cur ? \App\Support\Format::relativeDue($cur->due_date, $today)['label'] : 'Berakhir '.\App\Support\Format::dateShort($end)"
                    :deltaDown="$curState === 'late'"
                    chart="equaliser"
                    :points="[2, 3, max(1, $openCount), max(1, $daysLeft ?? 1)]"
                    moreLabel="Lihat detail"
                    :href="$cur ? route('tenant.invoices.show', $cur) : route('tenant.account')" />
            </div>

            {{-- Corbel Dark Hero Gauge --}}
            @if($cur)
                <x-gauge-hero
                    :eyebrow="'Tagihan '.$cur->code"
                    :title="\App\Support\Format::rupiah($curTotal)"
                    :subtitle="'Jatuh tempo '.\App\Support\Format::dateLong($cur->due_date)"
                    :percent="$curState === 'pending' ? 90 : $paidRate"
                    :gaugeLabel="$curState === 'pending' ? 'Dicek' : 'Riwayat lunas'"
                    :badge="$curState === 'late' ? 'Terlambat' : ($curState === 'pending' ? 'Menunggu cek' : 'Aktif')">
                    <div class="flex flex-wrap items-center gap-2.5">
                        @if($curState !== 'pending')
                            <a href="{{ route('tenant.invoices.pay', $cur) }}" class="cb-btn cb-btn-sm bg-white text-[#14202a] hover:bg-slate-100">
                                <x-icon name="camera" class="w-4 h-4" /> Kirim bukti bayar
                            </a>
                        @endif
                        <a href="{{ route('tenant.invoices.show', $cur) }}" class="cb-btn cb-btn-sm bg-white/14 text-white hover:bg-white/22">
                            Rincian tagihan
                        </a>
                    </div>
                </x-gauge-hero>
            @else
                <x-gauge-hero
                    eyebrow="Status Pembayaran"
                    title="Semua tagihan lunas"
                    :subtitle="$next ? 'Tagihan berikutnya terbit '.\App\Support\Format::dateLong($next['issue_date']) : 'Tidak ada tagihan berikutnya dalam kontrak ini.'"
                    :percent="100"
                    gaugeLabel="Lunas"
                    badge="Aman">
                    <a href="{{ route('tenant.history') }}" class="cb-btn cb-btn-sm bg-white/14 text-white hover:bg-white/22">
                        Lihat riwayat pembayaran
                    </a>
                </x-gauge-hero>
            @endif

            @if($cur)
                @if($curState === 'late')
                    <x-callout tone="late">
                        <b>Tagihan terlambat.</b>
                        {{ $property->late_fee_enabled ? 'Denda '.\App\Support\Format::rupiah($property->late_fee_per_day).'/hari berjalan sampai dibayar.' : 'Segera bayar agar tidak menumpuk.' }}
                    </x-callout>
                @endif

                @if($lastPayment && $lastPayment->status === 'rejected' && $curState !== 'pending')
                    <x-callout tone="late">
                        <b>Bukti sebelumnya ditolak:</b> {{ $lastPayment->reject_reason }} Silakan kirim ulang.
                    </x-callout>
                @endif

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-start">
                    <a href="{{ route('tenant.invoices.show', $cur) }}" class="block" aria-label="Rincian {{ $cur->code }}">
                        @include('shared.invoice-receipt', ['invoice' => $cur, 'today' => $today])
                    </a>

                    <div class="flex flex-col gap-4">
                        @if($curState === 'pending')
                            <x-callout tone="pending" icon="circle-check">
                                Bukti bayarmu sudah terkirim dan sedang dicek pemilik. Kamu akan melihat status <b>Lunas</b> di sini setelah diterima.
                            </x-callout>
                        @else
                            @include('shared.bank-card', ['property' => $property])
                        @endif

                        @if($openCount > 1)
                            <p class="text-[13px] text-[var(--cb-faint)]">
                                Ada {{ $openCount - 1 }} tagihan lain yang belum lunas. <a href="{{ route('tenant.history') }}" class="font-semibold text-[var(--accent-text)] hover:underline">Lihat semua</a>
                            </p>
                        @endif
                    </div>
                </div>
            @endif

            @if($contract->end_requested_at)
                <x-callout tone="info">
                    Pengajuan selesai sewa sudah dikirim ke pemilik. <a href="{{ route('tenant.account') }}" class="font-semibold text-[var(--accent-text)] underline">Lihat detail</a>
                </x-callout>
            @elseif($phase === 'ending' || $phase === 'expired')
                <x-callout tone="info">
                    Sewamu {{ $daysLeft >= 0 ? ($daysLeft === 0 ? 'berakhir hari ini' : "berakhir {$daysLeft} hari lagi") : 'sudah berakhir' }} ({{ \App\Support\Format::date($end) }}). Hubungi pemilik untuk perpanjang, atau <a href="{{ route('tenant.account') }}" class="font-semibold text-[var(--accent-text)] underline">ajukan selesai sewa</a>.
                </x-callout>
            @endif

            @if(count($barItems) > 0)
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <x-bar-chart
                        title="Riwayat tagihan bulanan"
                        subtitle="Nominal tagihan per periode"
                        :items="$barItems" />

                    <x-donut-chart
                        title="Status seluruh tagihan"
                        subtitle="Ringkasan pembayaranmu"
                        centerLabel="Total"
                        :segments="$donutSegments" />
                </div>
            @endif

            <x-section title="Keluhan" actionLabel="Lihat semua" :actionHref="route('tenant.tickets.index')">
                <x-card flush>
                    <x-list>
                        @foreach($tickets->take(2) as $t)
                            @php
                                $lastMsg = $t->updates->whereNotNull('message')->last();
                                $tTone = $t->status === 'new' ? 'late' : 'info';
                            @endphp
                            <x-list-row
                                :href="route('tenant.tickets.show', $t)"
                                :title="$t->title"
                                :subtitle="$lastMsg ? $lastMsg->message : $t->code.' · menunggu tanggapan'">
                                <x-slot:leading><x-icon-tile icon="wrench" :tone="$tTone" /></x-slot:leading>
                                <x-slot:trailing><x-badge :tone="$tTone">{{ \App\Services\TicketService::STATUS_LABELS[$t->status] }}</x-badge></x-slot:trailing>
                            </x-list-row>
                        @endforeach
                        <x-list-row :href="route('tenant.tickets.create')" title="Laporkan masalah" subtitle="Air, listrik, internet, atau fasilitas kamar">
                            <x-slot:leading><x-icon-tile icon="message-square" /></x-slot:leading>
                        </x-list-row>
                    </x-list>
                </x-card>
            </x-section>
        @endif
    </main>
</x-layouts.tenant>
