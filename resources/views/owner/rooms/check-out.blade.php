<x-layouts.owner :title="'Check-out kamar '.$room->room_number">
    <x-top-bar :back="route('owner.rooms.show', $room)" :title="'Check-out kamar '.$room->room_number" :subtitle="$property->name" />

    <div
        x-data="{
            deductions: [],
            settle: {{ $contract->deposit > 0 ? 'true' : 'false' }},
            confirm: false,
            deposit: {{ (int) $contract->deposit }},
            outstandingTotal: {{ (int) $preview['outstandingTotal'] }},
            hasOutstanding: {{ $preview['outstanding']->isNotEmpty() ? 'true' : 'false' }},
            deductionTotal() {
                return this.deductions.reduce((s, d) => s + (Number(d.amount) || 0), 0);
            },
            refund() {
                return this.deposit - this.deductionTotal() - (this.deposit > 0 && this.settle ? this.outstandingTotal : 0);
            },
            blocked() {
                return this.hasOutstanding && !(this.deposit > 0 && this.settle);
            },
            fmt(n) { return (n < 0 ? '−Rp' : 'Rp') + Math.abs(Math.round(n)).toLocaleString('id-ID'); }
        }"
        class="flex-1 flex flex-col"
    >
        <main class="px-5 py-4 flex-1 flex flex-col gap-5">
            <x-card>
                <div class="flex items-center gap-3">
                    <x-avatar :name="$tenant->name" />
                    <div>
                        <b class="block text-[15px]">{{ $tenant->name }}</b>
                        <small class="text-[13px] text-[var(--text-3)]">Sejak {{ \App\Support\Format::date($contract->start_date) }} · kontrak s.d. {{ \App\Support\Format::date($contractEnd) }}</small>
                    </div>
                </div>
            </x-card>

            <form id="checkout-form" method="POST" action="{{ route('owner.rooms.checkout.store', $room) }}" class="flex flex-col gap-5">
                @csrf
                <x-field label="Tanggal keluar" for="checkout_date" :error="$errors->first('checkout_date')">
                    <input id="checkout_date" name="checkout_date" type="date" min="{{ $contract->start_date->toDateString() }}" value="{{ old('checkout_date', $date->toDateString()) }}" class="oke-input" required>
                </x-field>

                <x-section title="Tagihan belum lunas" :description="$preview['outstanding']->isNotEmpty() ? null : 'Semua tagihan sampai tanggal keluar sudah lunas.'">
                    @if($preview['outstanding']->isNotEmpty())
                        <x-card flush>
                            <x-list>
                                @foreach($preview['outstanding'] as $inv)
                                    <x-list-row :href="route('owner.bills.show', $inv)" :title="$billing->invoicePeriodLabel($inv, $contract->cycle_months)" :subtitle="'Jatuh tempo '.\App\Support\Format::date($inv->due_date)">
                                        <x-slot:trailing>
                                            <x-money :value="$billing->total($inv, $property, $today)" size="sm" />
                                        </x-slot:trailing>
                                    </x-list-row>
                                @endforeach
                            </x-list>
                        </x-card>
                        @if($contract->deposit > 0)
                            <x-card>
                                <label class="flex items-start justify-between gap-3 cursor-pointer">
                                    <span>
                                        <b class="block text-[14.5px]">Lunasi dari deposit</b>
                                        <small class="text-[12.5px] text-[var(--text-3)]">Total {{ \App\Support\Format::rupiah($preview['outstandingTotal']) }} dipotong dari deposit penghuni.</small>
                                    </span>
                                    <input type="checkbox" name="settle_from_deposit" value="1" x-model="settle" class="mt-1 w-5 h-5 accent-[var(--accent)]">
                                </label>
                            </x-card>
                        @endif
                        <div x-show="blocked()" x-cloak>
                            <x-callout tone="late">
                                Selesaikan tagihan di atas dulu (catat bayar tunai di halaman tagihan) sebelum check-out.
                            </x-callout>
                        </div>
                    @endif
                </x-section>

                <x-section :title="$contract->deposit > 0 ? 'Potongan kerusakan' : 'Catatan kerusakan'"
                           :description="$contract->deposit > 0 ? 'Kosongkan bila kamar dalam kondisi baik.' : 'Tanpa deposit: catat kerusakan yang sudah diperbaiki/dibayar penghuni sebelum keluar.'">
                    @if($contract->deposit > 0)
                        <div class="flex flex-col gap-2">
                            <template x-for="(d, i) in deductions" :key="i">
                                <div class="flex gap-2 items-center">
                                    <input :name="'deductions['+i+'][label]'" x-model="d.label" type="text" placeholder="mis. Kunci hilang" class="oke-input flex-1">
                                    <input :name="'deductions['+i+'][amount]'" x-model.number="d.amount" type="number" min="1" placeholder="Nominal" class="oke-input w-32 mono">
                                    <button type="button" @click="deductions.splice(i, 1)" class="w-11 h-12 rounded-[var(--r-md)] grid place-items-center text-[var(--late)] hover:bg-[var(--late-soft)]" aria-label="Hapus potongan">
                                        <x-icon name="trash" class="w-4 h-4" />
                                    </button>
                                </div>
                            </template>
                            <button type="button" @click="deductions.push({ label: '', amount: '' })" class="oke-btn oke-btn-secondary oke-btn-sm self-start">
                                <x-icon name="plus" class="w-4 h-4" /> Tambah potongan
                            </button>
                        </div>
                    @endif

                    <x-field label="Catatan kondisi kamar" for="co_note" optional>
                        <textarea id="co_note" name="note" rows="2" class="oke-input min-h-[72px]" placeholder="mis. Kamar bersih, kunci dikembalikan 2.">{{ old('note') }}</textarea>
                    </x-field>
                </x-section>

                @if($contract->deposit > 0)
                    <x-section title="Pengembalian deposit">
                        <x-card>
                            <dl class="flex flex-col gap-2 text-[14px]">
                                <div class="flex justify-between"><dt>Deposit diterima</dt><dd>{{ \App\Support\Format::rupiah($contract->deposit) }}</dd></div>
                                <div class="flex justify-between text-[var(--late)]" x-show="settle && outstandingTotal > 0">
                                    <dt>Pelunasan tagihan</dt><dd x-text="'−'+fmt(outstandingTotal)"></dd>
                                </div>
                                <div class="flex justify-between text-[var(--late)]" x-show="deductionTotal() > 0">
                                    <dt>Potongan kerusakan</dt><dd x-text="'−'+fmt(deductionTotal())"></dd>
                                </div>
                                <div class="flex justify-between pt-2 border-t border-[var(--border-strong)] font-bold">
                                    <dt>Dikembalikan</dt>
                                    <dd class="num text-[18px]" :class="refund() < 0 ? 'text-[var(--late)]' : ''" x-text="fmt(refund())"></dd>
                                </div>
                            </dl>
                        </x-card>
                        <div x-show="refund() < 0" x-cloak>
                            <x-callout tone="late">Deposit tidak cukup untuk menutup potongan dan tunggakan.</x-callout>
                        </div>
                    </x-section>
                @endif
            </form>
        </main>

        <x-action-bar>
            <button type="button" @click="confirm = true" :disabled="blocked() || refund() < 0" class="oke-btn oke-btn-danger-solid w-full">
                Check-out
            </button>
        </x-action-bar>

        <div x-show="confirm" x-cloak class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/40 p-4" role="dialog" aria-modal="true">
            <div @click.outside="confirm = false" class="w-full max-w-[420px] rounded-[var(--r-xl)] bg-[var(--surface)] p-5 border border-[var(--border)] shadow-2xl">
                <h3 class="text-[18px] font-bold">Check-out {{ explode(' ', $tenant->name)[0] }}?</h3>
                <p class="text-[14px] text-[var(--text-2)] mt-1">Kontrak selesai, kamar {{ $room->room_number }} kembali kosong, dan tagihan setelah tanggal keluar dibatalkan.</p>
                <div class="flex gap-2.5 mt-5">
                    <button type="button" @click="confirm = false" class="oke-btn oke-btn-secondary flex-1">Batal</button>
                    <button type="submit" form="checkout-form" class="oke-btn oke-btn-danger-solid flex-1">Ya, check-out</button>
                </div>
            </div>
        </div>
    </div>
</x-layouts.owner>
