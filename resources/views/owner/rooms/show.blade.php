<x-layouts.owner :title="'Kamar '.$room->room_number">
    @php
        $statusTone = $room->status === 'occupied' ? 'ok' : ($room->status === 'maintenance' ? 'late' : 'neutral');
        $statusLabel = \App\Services\RoomService::STATUS_LABELS[$room->status];
        $rates = [['label' => 'Sewa kamar', 'value' => \App\Support\Format::rupiah($contract?->rent ?? $room->rent)]];
        foreach ($property->fees as $f) {
            $rates[] = ['label' => $f->name, 'value' => \App\Support\Format::rupiah($f->amount)];
        }
        foreach ($room->extraFees as $f) {
            $rates[] = ['label' => $f->name, 'hint' => 'Khusus kamar ini', 'value' => \App\Support\Format::rupiah($f->amount)];
        }
        if ($property->electricity_metered) {
            $rates[] = ['label' => 'Listrik', 'hint' => 'Rp'.\App\Support\Format::number($property->electricity_rate_per_kwh).'/kWh · dicatat tiap bulan', 'value' => 'Sesuai pemakaian', 'variant' => 'muted'];
        }
    @endphp

    <div x-data="{ menu: false, maint: false, del: false, extend: false }" class="flex-1 flex flex-col">
        <x-top-bar :back="route('owner.rooms.index')">
            <x-slot:actions>
                <button type="button" @click="menu = true" class="w-10 h-10 rounded-[var(--r-md)] grid place-items-center hover:bg-[var(--surface-sunken)]" aria-label="Opsi kamar">
                    <x-icon name="ellipsis" class="w-5 h-5" />
                </button>
            </x-slot:actions>
        </x-top-bar>

        <main class="px-5 py-4 flex flex-col gap-5 flex-1">
            <div>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[13px] text-[var(--text-3)]">
                            {{ $property->name }} · Lantai {{ $room->floor }}{{ $room->size ? " · {$room->size}" : '' }}
                        </p>
                        <h1 class="num text-[32px] font-bold leading-tight mt-0.5">Kamar {{ $room->room_number }}</h1>
                    </div>
                    <x-badge :tone="$statusTone">{{ $statusLabel }}</x-badge>
                </div>
                @if(! empty($room->facilities))
                    <div class="flex flex-wrap gap-1.5 mt-3">
                        @foreach($room->facilities as $f)
                            <x-badge plain>{{ $f }}</x-badge>
                        @endforeach
                    </div>
                @endif
            </div>

            @if($room->status === 'maintenance' && $room->maintenance_note)
                <x-callout tone="late" icon="wrench">
                    <b>Sedang diperbaiki:</b> {{ $room->maintenance_note }}. Sejak {{ \App\Support\Format::date($room->maintenance_since) }}.
                </x-callout>
            @endif

            @if($contract)
                @php
                    $tenant = $contract->tenant;
                    $end = $schedule->contractEnd($contract);
                    $phase = $schedule->contractPhase($contract, $today);
                    $daysLeft = $schedule->daysBetween($today, $end);
                    $next = $billing->nextIssue($contract);
                @endphp

                @if($contract->end_requested_at)
                    <x-callout tone="info">
                        <b>{{ explode(' ', $tenant->name)[0] }} mengajukan selesai sewa</b> pada {{ \App\Support\Format::date($contract->planned_end_date) }}.
                        @if($contract->end_note) “{{ $contract->end_note }}” @endif
                        Lakukan check-out di tanggal tersebut.
                    </x-callout>
                @elseif($phase === 'ending')
                    <x-callout tone="info">
                        Kontrak berakhir {{ $daysLeft === 0 ? 'hari ini' : "{$daysLeft} hari lagi" }} ({{ \App\Support\Format::date($end) }}). Tanyakan ke penghuni apakah akan perpanjang.
                    </x-callout>
                @elseif($phase === 'expired')
                    <x-callout tone="late">
                        Kontrak sudah berakhir {{ \App\Support\Format::date($end) }}. Perpanjang atau lakukan check-out.
                    </x-callout>
                @endif

                <x-section title="Penghuni">
                    <x-card class="flex flex-col gap-3">
                        <div class="flex items-center gap-3">
                            <x-avatar :name="$tenant->name" />
                            <div class="flex-1 min-w-0">
                                <b class="block text-[15px] truncate">{{ $tenant->name }}</b>
                                <small class="block text-[13px] text-[var(--text-3)]">{{ \App\Support\Format::maskPhone($tenant->phone) }} · sejak {{ \App\Support\Format::date($contract->start_date) }}</small>
                                @if($tenant->id_photo_path)
                                    <a href="{{ route('media.ktp', $tenant) }}" target="_blank" class="text-[12px] font-semibold text-[var(--accent-text)] hover:underline">Lihat arsip KTP</a>
                                @endif
                            </div>
                            <a href="tel:{{ $tenant->phone }}" class="w-11 h-11 rounded-[var(--r-md)] grid place-items-center border border-[var(--border)] bg-[var(--surface)]" aria-label="Telepon {{ $tenant->name }}">
                                <x-icon name="phone" class="w-5 h-5" />
                            </a>
                        </div>

                        @if(! $tenant->user_id)
                            <x-callout tone="neutral">
                                Belum punya akun. Berikan kode aktivasi <b class="mono">{{ $tenant->activation_code }}</b> agar penghuni bisa melihat tagihan & kirim bukti bayar.
                                <button type="button" onclick="window.okekostCopy('{{ $tenant->activation_code }}', 'Kode aktivasi disalin')" class="inline-flex items-center gap-1 font-semibold text-[var(--accent-text)] ml-1 hover:underline">
                                    <x-icon name="copy" class="w-3.5 h-3.5" /> Salin
                                </button>
                            </x-callout>
                        @endif
                    </x-card>
                </x-section>

                <x-section title="Tagihan" actionLabel="Semua tagihan" :actionHref="route('owner.bills.index', ['kamar' => $room->id])">
                    <x-card flush>
                        <x-list>
                            @foreach($recentInvoices as $inv)
                                @php
                                    $st = $billing->invoiceState($inv, $today);
                                    $tot = $billing->total($inv, $property, $today);
                                    $stTone = match($st) { 'paid' => 'ok', 'pending' => 'pending', 'late' => 'late', default => 'neutral' };
                                    $stLbl = match($st) { 'paid' => 'Lunas', 'pending' => 'Menunggu dicek', 'late' => 'Terlambat', default => 'Belum dibayar' };
                                @endphp
                                <x-list-row :href="route('owner.bills.show', $inv)" :title="$billing->invoicePeriodLabel($inv, $contract->cycle_months)" :subtitle="'Jatuh tempo '.\App\Support\Format::dateShort($inv->due_date)">
                                    <x-slot:trailing>
                                        <div class="flex flex-col items-end gap-1">
                                            <x-money :value="$tot" size="sm" />
                                            <x-badge :tone="$stTone">{{ $stLbl }}</x-badge>
                                        </div>
                                    </x-slot:trailing>
                                </x-list-row>
                            @endforeach
                        </x-list>
                    </x-card>
                </x-section>

                <x-section title="Kontrak">
                    <x-card>
                        <div class="flex flex-col gap-3 text-[13.5px]">
                            <div>
                                <b class="block">Check-in {{ \App\Support\Format::date($contract->start_date) }}</b>
                                <small class="text-[var(--text-3)]">{{ $contract->deposit > 0 ? 'Deposit '.\App\Support\Format::rupiah($contract->deposit) : 'Tanpa deposit' }}</small>
                            </div>
                            <div>
                                <b class="block">{{ $schedule->cycleLabel($contract->cycle_months) }} · {{ $schedule->termLabel($contract->term_months) }}</b>
                                <small class="text-[var(--text-3)]">
                                    {{ $next ? 'Tagihan berikutnya terbit '.\App\Support\Format::dateShort($next['issue_date']).', jatuh tempo '.\App\Support\Format::dateShort($next['due_date']) : 'Semua tagihan kontrak sudah terbit' }}
                                    @if($contract->extensions->isNotEmpty()) · diperpanjang {{ $contract->extensions->count() }}× @endif
                                </small>
                            </div>
                            <div>
                                <b class="block">Berakhir {{ \App\Support\Format::date($end) }}</b>
                                <small class="text-[var(--text-3)]">{{ $contract->deposit > 0 ? 'Deposit dikembalikan saat check-out' : 'Kerusakan diselesaikan saat check-out' }}</small>
                            </div>
                        </div>
                    </x-card>
                </x-section>
            @endif

            <x-section title="Tarif bulanan" :description="$contract ? 'Tarif sewa dikunci sejak check-in.' : 'Berlaku untuk penghuni berikutnya.'">
                <x-card>
                    <x-desc-list :items="$rates" />
                </x-card>
            </x-section>

            @if($history->isNotEmpty())
                <x-section title="Riwayat hunian">
                    <x-card flush>
                        <x-list>
                            @foreach($history as $hc)
                                @php
                                    $outDate = $hc->checkout?->checkout_date ?? $schedule->contractEnd($hc);
                                    $sub = \App\Support\Format::date($hc->start_date).' – '.\App\Support\Format::date($outDate)
                                        .($hc->checkout && $hc->deposit > 0 ? ' · deposit kembali '.\App\Support\Format::rupiah($hc->checkout->refund) : '');
                                @endphp
                                <x-list-row :title="$hc->tenant->name" :subtitle="$sub" wrap>
                                    <x-slot:leading><x-avatar :name="$hc->tenant->name" size="sm" /></x-slot:leading>
                                </x-list-row>
                            @endforeach
                        </x-list>
                    </x-card>
                </x-section>
            @endif
        </main>

        <x-action-bar>
            @if($room->status === 'occupied')
                <a href="{{ route('owner.rooms.checkout', $room) }}" class="oke-btn oke-btn-danger flex-1">
                    <x-icon name="log-out" class="w-4 h-4" /> Check-out
                </a>
                <button type="button" @click="extend = true" class="oke-btn oke-btn-primary flex-1">
                    <x-icon name="calendar-plus" class="w-4 h-4" /> Perpanjang
                </button>
            @elseif($room->status === 'maintenance')
                <form method="POST" action="{{ route('owner.rooms.maintenance', $room) }}" class="w-full">
                    @csrf
                    <input type="hidden" name="clear" value="1">
                    <button type="submit" class="oke-btn oke-btn-primary w-full">Selesai diperbaiki</button>
                </form>
            @else
                <a href="{{ route('owner.rooms.checkin', $room) }}" class="oke-btn oke-btn-primary w-full">
                    <x-icon name="door-open" class="w-4 h-4" /> Check-in penghuni
                </a>
            @endif
        </x-action-bar>

        {{-- Sheet Opsi Kamar --}}
        <div x-show="menu" x-cloak class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/40 p-4" role="dialog" aria-modal="true">
            <div @click.outside="menu = false" class="w-full max-w-[420px] rounded-[var(--r-xl)] bg-[var(--surface)] border border-[var(--border)] overflow-hidden shadow-2xl">
                <div class="px-5 py-3.5 border-b border-[var(--divider)] font-bold">Kamar {{ $room->room_number }}</div>
                <x-list>
                    <x-list-row :href="route('owner.rooms.edit', $room)" title="Ubah data kamar" :chevron="false">
                        <x-slot:leading><x-icon name="pencil" class="w-5 h-5" /></x-slot:leading>
                    </x-list-row>
                    @if($room->status === 'vacant')
                        <div role="listitem">
                            <button type="button" @click="menu = false; maint = true" class="flex items-center gap-3 min-h-[60px] px-4 py-3 text-left w-full hover:bg-[var(--surface-hover)]">
                                <x-icon name="wrench" class="w-5 h-5" />
                                <span>
                                    <b class="block text-[15px] font-semibold">Tandai sedang diperbaiki</b>
                                    <small class="text-[13px] text-[var(--text-3)]">Kamar tidak bisa di-check-in sementara</small>
                                </span>
                            </button>
                        </div>
                    @endif
                    @if($canDelete)
                        <div role="listitem">
                            <button type="button" @click="menu = false; del = true" class="flex items-center gap-3 min-h-[60px] px-4 py-3 text-left w-full hover:bg-[var(--surface-hover)] text-[var(--late)]">
                                <x-icon name="trash" class="w-5 h-5" />
                                <b class="text-[15px] font-semibold">Hapus kamar</b>
                            </button>
                        </div>
                    @endif
                </x-list>
            </div>
        </div>

        {{-- Sheet Perbaikan --}}
        <div x-show="maint" x-cloak class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/40 p-4" role="dialog" aria-modal="true">
            <div @click.outside="maint = false" class="w-full max-w-[420px] rounded-[var(--r-xl)] bg-[var(--surface)] p-5 border border-[var(--border)] shadow-2xl">
                <h3 class="text-[18px] font-bold">Tandai sedang diperbaiki</h3>
                <form method="POST" action="{{ route('owner.rooms.maintenance', $room) }}" class="mt-3 flex flex-col gap-4">
                    @csrf
                    <x-field label="Apa yang diperbaiki?" for="maint_note">
                        <input id="maint_note" name="note" type="text" placeholder="mis. Cat ulang dinding" class="oke-input" required>
                    </x-field>
                    <div class="flex gap-2.5">
                        <button type="button" @click="maint = false" class="oke-btn oke-btn-secondary flex-1">Batal</button>
                        <button type="submit" class="oke-btn oke-btn-primary flex-1">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Sheet Hapus Kamar --}}
        <div x-show="del" x-cloak class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/40 p-4" role="dialog" aria-modal="true">
            <div @click.outside="del = false" class="w-full max-w-[420px] rounded-[var(--r-xl)] bg-[var(--surface)] p-5 border border-[var(--border)] shadow-2xl">
                <h3 class="text-[18px] font-bold">Hapus kamar {{ $room->room_number }}?</h3>
                <p class="text-[14px] text-[var(--text-2)] mt-1">Kamar ini belum pernah dihuni, jadi bisa dihapus permanen.</p>
                <div class="flex gap-2.5 mt-5">
                    <button type="button" @click="del = false" class="oke-btn oke-btn-secondary flex-1">Batal</button>
                    <form method="POST" action="{{ route('owner.rooms.destroy', $room) }}" class="flex-1">
                        @csrf @method('DELETE')
                        <button type="submit" class="oke-btn oke-btn-danger-solid w-full">Hapus</button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Sheet Perpanjang Kontrak --}}
        @if($contract)
            @php $extOpts = $schedule->termOptions($contract->cycle_months); @endphp
            <div x-show="extend" x-cloak class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/40 p-4" role="dialog" aria-modal="true">
                <div @click.outside="extend = false" class="w-full max-w-[420px] rounded-[var(--r-xl)] bg-[var(--surface)] p-5 border border-[var(--border)] shadow-2xl">
                    <h3 class="text-[18px] font-bold">Perpanjang sewa</h3>
                    <p class="text-[13.5px] text-[var(--text-2)] mt-1">Kontrak saat ini berakhir {{ \App\Support\Format::date($schedule->contractEnd($contract)) }}. Tarif tetap {{ \App\Support\Format::rupiah($contract->rent) }}/bulan.</p>
                    <form method="POST" action="{{ route('owner.contracts.extend', $contract) }}" class="mt-4 flex flex-col gap-4">
                        @csrf
                        <div class="grid gap-2" style="grid-template-columns: repeat({{ count($extOpts) }}, minmax(0, 1fr));">
                            @foreach($extOpts as $m)
                                <label class="cursor-pointer">
                                    <input type="radio" name="months" value="{{ $m }}" class="peer sr-only" @checked($m === (in_array(6, $extOpts, true) ? 6 : $extOpts[0]))>
                                    <span class="block text-center py-2.5 rounded-[var(--r-md)] border border-[var(--border)] text-[13.5px] font-semibold peer-checked:bg-[var(--accent)] peer-checked:text-[var(--on-accent)]">{{ $schedule->termLabel($m) }}</span>
                                </label>
                            @endforeach
                        </div>
                        <div class="flex gap-2.5">
                            <button type="button" @click="extend = false" class="oke-btn oke-btn-secondary flex-1">Batal</button>
                            <button type="submit" class="oke-btn oke-btn-primary flex-1">Perpanjang</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-layouts.owner>
