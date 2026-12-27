<x-layouts.tenant title="Tagihan" :tabs="true">
    <header class="px-5 pt-5 pb-2 flex items-center gap-3">
        <x-avatar :name="$user->name" />
        <div class="min-w-0 flex-1">
            <small class="block text-[12.5px] text-[var(--text-3)]">
                {{ $room && $property ? "Kamar {$room->room_number} · {$property->name}" : 'Tidak ada sewa aktif' }}
            </small>
            <h1 class="text-[20px] font-bold truncate">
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
        @elseif($cur)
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

            <a href="{{ route('tenant.invoices.show', $cur) }}" class="block" aria-label="Rincian {{ $cur->code }}">
                @include('shared.invoice-receipt', ['invoice' => $cur, 'today' => $today])
            </a>

            @if($curState === 'pending')
                <x-callout tone="pending" icon="circle-check">
                    Bukti bayarmu sudah terkirim dan sedang dicek pemilik. Kamu akan melihat status <b>Lunas</b> di sini setelah diterima.
                </x-callout>
            @else
                @include('shared.bank-card', ['property' => $property])
            @endif

            @if($openCount > 1)
                <p class="text-[13px] text-[var(--text-3)]">
                    Ada {{ $openCount - 1 }} tagihan lain yang belum lunas. <a href="{{ route('tenant.history') }}" class="font-semibold text-[var(--accent-text)] hover:underline">Lihat semua</a>
                </p>
            @endif
        @else
            <x-card>
                <x-empty-state
                    icon="circle-check"
                    title="Semua tagihan lunas"
                    :description="$next ? 'Tagihan berikutnya terbit '.\App\Support\Format::dateLong($next['issue_date']).' dan jatuh tempo '.\App\Support\Format::date($next['due_date']).'.' : 'Tidak ada tagihan berikutnya dalam kontrak ini.'" />
            </x-card>
        @endif

        @if($contract)
            @php
                $end = $schedule->contractEnd($contract);
                $phase = $schedule->contractPhase($contract, $today);
                $daysLeft = $schedule->daysBetween($today, $end);
            @endphp
            @if($contract->end_requested_at)
                <x-callout tone="info">
                    Pengajuan selesai sewa sudah dikirim ke pemilik. <a href="{{ route('tenant.account') }}" class="font-semibold text-[var(--accent-text)] underline">Lihat detail</a>
                </x-callout>
            @elseif($phase === 'ending' || $phase === 'expired')
                <x-callout tone="info">
                    Sewamu {{ $daysLeft >= 0 ? ($daysLeft === 0 ? 'berakhir hari ini' : "berakhir {$daysLeft} hari lagi") : 'sudah berakhir' }} ({{ \App\Support\Format::date($end) }}). Hubungi pemilik untuk perpanjang, atau <a href="{{ route('tenant.account') }}" class="font-semibold text-[var(--accent-text)] underline">ajukan selesai sewa</a>.
                </x-callout>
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

    @if($cur && $curState !== 'pending')
        <x-action-bar>
            <a href="{{ route('tenant.invoices.pay', $cur) }}" class="oke-btn oke-btn-primary w-full">
                <x-icon name="camera" class="w-4 h-4" /> Kirim bukti bayar
            </a>
        </x-action-bar>
    @endif
</x-layouts.tenant>
