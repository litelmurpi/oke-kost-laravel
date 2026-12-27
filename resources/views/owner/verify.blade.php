<x-layouts.owner title="Cek bukti bayar">
    @if(! $payment)
        <x-top-bar :back="route('owner.bills.index')" title="Cek bukti bayar" />
        <main class="px-5 py-8">
            <x-empty-state icon="circle-check" title="Semua bukti sudah dicek" description="Bukti bayar baru dari penghuni akan muncul di sini.">
                <x-slot:action>
                    <a href="{{ route('owner.bills.index') }}" class="oke-btn oke-btn-secondary">Ke daftar tagihan</a>
                </x-slot:action>
            </x-empty-state>
        </main>
    @else
        @php
            $inv = $payment->invoice;
            $room = $inv->contract->room;
            $tenant = $inv->contract->tenant;
            $sub = $billing->subtotal($inv);
            $feeAtTransfer = $billing->lateFee($inv, $property, $payment->transfer_date);
            $daysLate = $billing->lateDays($inv, $property, $payment->transfer_date);
            $expected = $sub + $feeAtTransfer;
            $diff = $payment->amount - $expected;
        @endphp

        <div x-data="{
            waive: false,
            rejectOpen: false,
            reason: @js($reasons[0]),
            sub: {{ $sub }},
            fee: {{ $feeAtTransfer }},
            paid: {{ $payment->amount }},
            expectedNow() { return this.sub + (this.waive ? 0 : this.fee); },
            diffNow() { return this.paid - this.expectedNow(); },
            fmt(n) { return 'Rp' + Math.abs(Math.round(n)).toLocaleString('id-ID'); }
        }" class="flex-1 flex flex-col">
            <x-top-bar :back="route('owner.bills.index')" title="Cek bukti bayar" :subtitle="($idx + 1).' dari '.$queue->count().' menunggu'">
                @if($queue->count() > 1)
                    <x-slot:actions>
                        <div class="flex gap-1 bg-[var(--surface-sunken)] p-1 rounded-[var(--r-sm)]">
                            @foreach($queue as $q)
                                <a href="{{ route('owner.verify.index', ['bayar' => $q->id]) }}"
                                   class="px-2 py-1 rounded text-[12px] font-semibold mono {{ $q->id === $payment->id ? 'bg-[var(--surface)] text-[var(--text)] shadow-xs' : 'text-[var(--text-3)]' }}">
                                    {{ $q->invoice->contract->room->room_number }}
                                </a>
                            @endforeach
                        </div>
                    </x-slot:actions>
                @endif
            </x-top-bar>

            <main class="px-5 py-4 flex-1 flex flex-col gap-4">
                <div class="flex items-center gap-3">
                    <x-avatar :name="$tenant->name" />
                    <div class="min-w-0">
                        <b class="block text-[15px] truncate">{{ $tenant->name }} · Kamar {{ $room->room_number }}</b>
                        <small class="text-[12.5px] text-[var(--text-3)]">
                            {{ $billing->invoiceTitle($inv, $inv->contract->cycle_months) }} · dikirim {{ \App\Support\Format::ago($payment->submitted_at) }}
                        </small>
                    </div>
                </div>

                @include('shared.proof-view', ['payment' => $payment, 'property' => $property])

                @if($payment->note)
                    <x-callout tone="neutral"><b>Catatan penghuni:</b> “{{ $payment->note }}”</x-callout>
                @endif

                <x-section title="Cocokkan">
                    <x-card class="flex flex-col gap-3">
                        <ul class="flex flex-col gap-3 text-[13.5px]">
                            <li class="flex items-start gap-2.5">
                                <span class="w-5 h-5 rounded-full grid place-items-center text-xs font-bold shrink-0 mt-0.5"
                                      :class="diffNow() >= 0 ? 'bg-[var(--ok-soft)] text-[var(--ok)]' : 'bg-[var(--late-soft)] text-[var(--late)]'">
                                    <span x-text="diffNow() >= 0 ? '✓' : '!'"></span>
                                </span>
                                <div>
                                    <b class="block" x-text="diffNow() === 0 ? 'Nominal sesuai tagihan' : (diffNow() > 0 ? 'Lebih ' + fmt(diffNow()) : 'Kurang ' + fmt(diffNow()))"></b>
                                    @if($feeAtTransfer > 0)
                                        <small x-show="!waive" class="text-[var(--text-3)]">Tagihan termasuk denda {{ $daysLate }} hari.</small>
                                    @endif
                                </div>
                            </li>
                            <li class="flex items-start gap-2.5">
                                @php $onTime = $payment->transfer_date->lte($inv->due_date); @endphp
                                <span class="w-5 h-5 rounded-full grid place-items-center text-xs font-bold shrink-0 mt-0.5 {{ $onTime ? 'bg-[var(--ok-soft)] text-[var(--ok)]' : 'bg-[var(--pending-soft)] text-[var(--pending)]' }}">
                                    {{ $onTime ? '✓' : '!' }}
                                </span>
                                <div>
                                    <b class="block">{{ $onTime ? 'Dibayar sebelum jatuh tempo' : 'Telat '.($daysLate ?: 'beberapa').' hari' }}</b>
                                    <small class="text-[var(--text-3)]">Tanggal transfer {{ \App\Support\Format::date($payment->transfer_date) }} · jatuh tempo {{ \App\Support\Format::date($inv->due_date) }}</small>
                                </div>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="w-5 h-5 rounded-full grid place-items-center text-xs font-bold shrink-0 mt-0.5 bg-[var(--neutral-soft)] text-[var(--neutral)]">?</span>
                                <div>
                                    <b class="block">Cek mutasi rekening</b>
                                    <small class="text-[var(--text-3)]">Pastikan dana masuk ke {{ $property->bank_name }} {{ $property->bank_account_number }} a.n. {{ $property->bank_account_holder }}</small>
                                </div>
                            </li>
                        </ul>

                        @if($feeAtTransfer > 0)
                            <div class="pt-3 border-t border-[var(--divider)]">
                                <label class="flex items-start justify-between gap-3 cursor-pointer">
                                    <span>
                                        <b class="block text-[14px]">Hapuskan denda</b>
                                        <small class="text-[12.5px] text-[var(--text-3)]">{{ \App\Support\Format::rupiah($feeAtTransfer) }} tidak ditagihkan{{ $daysLate <= 2 ? ", telat hanya {$daysLate} hari" : '' }}.</small>
                                    </span>
                                    <input type="checkbox" x-model="waive" class="mt-1 w-5 h-5 accent-[var(--accent)]">
                                </label>
                            </div>
                        @endif
                    </x-card>
                </x-section>

            </main>

            <x-action-bar class="flex-col items-stretch gap-2">
                <dl class="flex flex-wrap justify-between gap-x-4 gap-y-1 text-[13px]" aria-live="polite">
                    <div><dt class="text-[var(--text-2)]">Total tagihan</dt><dd class="num font-bold" x-text="fmt(expectedNow())">{{ \App\Support\Format::rupiah($expected) }}</dd></div>
                    <div><dt class="text-[var(--text-2)]">Ditransfer</dt><dd class="num font-bold">{{ \App\Support\Format::rupiah($payment->amount) }}</dd></div>
                    <div><dt class="text-[var(--text-2)]">Sisa tagihan</dt><dd class="num font-bold" :class="diffNow() < 0 && 'text-[var(--late)]'" x-text="fmt(Math.max(0, -diffNow()))">{{ \App\Support\Format::rupiah(max(0, -$diff)) }}</dd></div>
                </dl>
                <p id="approval-help" x-show="diffNow() < 0" class="text-[12.5px] text-[var(--late)]">Selisih harus diselesaikan sebelum tagihan bisa ditandai lunas.</p>
                <div class="flex gap-3">
                    <button id="reject-proof" type="button" @click="rejectOpen = true" aria-haspopup="dialog" class="oke-btn oke-btn-danger flex-[0.7]">
                        <x-icon name="x" class="w-4 h-4" /> Tolak
                    </button>
                    <form method="POST" action="{{ route('owner.verify.approve', $payment) }}" class="flex-1">
                        @csrf
                        <input type="hidden" name="waive_late_fee" value="0" :value="waive ? '1' : '0'">
                        <button type="submit" @disabled($diff < 0) :disabled="diffNow() < 0" :aria-describedby="diffNow() < 0 ? 'approval-help' : null" class="oke-btn oke-btn-primary w-full">
                            <x-icon name="check" class="w-4 h-4" /> Tandai lunas
                        </button>
                    </form>
                </div>
            </x-action-bar>

            <x-modal id="reject-payment-dialog" title="Tolak bukti bayar?" open-var="rejectOpen" return-to="reject-proof">
                    <p class="text-[13.5px] text-[var(--text-2)] mt-1">Penghuni akan melihat alasanmu dan diminta mengirim bukti baru.</p>

                    <form method="POST" action="{{ route('owner.verify.reject', $payment) }}" class="mt-4 flex flex-col gap-3">
                        @csrf
                        <div class="flex flex-col gap-1.5" role="radiogroup" aria-label="Alasan">
                            @foreach($reasons as $r)
                                <label class="cursor-pointer">
                                    <input type="radio" name="reason" value="{{ $r }}" x-model="reason" class="peer sr-only" @if($loop->first) autofocus @endif>
                                    <span class="block px-3.5 py-2.5 rounded-[var(--r-md)] border border-[var(--border)] text-[13.5px] font-medium peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-[var(--accent-text)] peer-checked:border-[var(--late)] peer-checked:bg-[var(--late-soft)] peer-checked:text-[var(--late)] peer-checked:font-semibold">{{ $r }}</span>
                                </label>
                            @endforeach
                        </div>
                        <x-field label="Keterangan tambahan" for="reject_detail" optional>
                            <textarea id="reject_detail" name="detail" rows="2" class="oke-input min-h-[72px]" placeholder="mis. Kurang Rp10.000 untuk denda."></textarea>
                        </x-field>
                        <div class="flex gap-2.5 mt-1">
                            <button type="button" @click="rejectOpen = false" class="oke-btn oke-btn-secondary flex-1">Batal</button>
                            <button type="submit" class="oke-btn oke-btn-danger-solid flex-1">Tolak bukti</button>
                        </div>
                    </form>
            </x-modal>
        </div>
    @endif
</x-layouts.owner>
