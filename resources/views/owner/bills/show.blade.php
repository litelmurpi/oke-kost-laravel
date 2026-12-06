<x-layouts.owner :title="'Tagihan Kamar '.$invoice->contract->room->room_number">
    @php
        $room = $invoice->contract->room;
        $tenant = $invoice->contract->tenant;
        $payLabel = ['pending' => 'Menunggu dicek', 'approved' => 'Diterima', 'rejected' => 'Ditolak'];
        $payTone = ['pending' => 'pending', 'approved' => 'ok', 'rejected' => 'late'];
    @endphp

    <div x-data="{ cashOpen: false, waive: false, base: {{ app(\App\Services\BillingService::class)->subtotal($invoice) }}, fee: {{ $fee }}, fmt(n) { return 'Rp' + Math.round(n).toLocaleString('id-ID'); } }" class="flex-1 flex flex-col">
        <x-top-bar :back="route('owner.bills.index')" :title="'Kamar '.$room->room_number" :subtitle="$tenant->name" />

        <main class="px-5 py-4 flex-1 flex flex-col gap-5">
            @include('shared.invoice-receipt', ['invoice' => $invoice, 'today' => $today])

            @if($invoice->status === 'paid')
                <a href="{{ route('owner.bills.pdf', $invoice) }}" class="oke-btn oke-btn-secondary w-full">
                    <x-icon name="download" class="w-4 h-4" /> Unduh Kuitansi PDF
                </a>
            @endif

            @if($pending)
                <x-callout tone="pending">
                    <b>Bukti bayar masuk</b> {{ \App\Support\Format::ago($pending->submitted_at) }} sebesar {{ \App\Support\Format::rupiah($pending->amount) }}. Periksa sebelum menandai lunas.
                </x-callout>
            @endif

            <x-section title="Penghuni">
                <x-card>
                    <div class="flex items-center gap-3">
                        <x-avatar :name="$tenant->name" />
                        <div class="flex-1 min-w-0">
                            <b class="block text-[15px] truncate">{{ $tenant->name }}</b>
                            <small class="text-[13px] text-[var(--text-3)]">Kamar {{ $room->room_number }} · {{ \App\Support\Format::maskPhone($tenant->phone) }}</small>
                        </div>
                        <a href="tel:{{ $tenant->phone }}" class="w-11 h-11 rounded-[var(--r-md)] grid place-items-center border border-[var(--border)] bg-[var(--surface)]" aria-label="Telepon {{ $tenant->name }}">
                            <x-icon name="phone" class="w-5 h-5" />
                        </a>
                    </div>
                </x-card>
            </x-section>

            @if($invoice->payments->isNotEmpty())
                <x-section title="Riwayat pembayaran">
                    <x-card flush>
                        <x-list>
                            @foreach($invoice->payments as $p)
                                <x-list-row
                                    :href="$p->status === 'pending' ? route('owner.verify.index', ['bayar' => $p->id]) : null"
                                    :title="($p->method === 'cash' ? 'Tunai' : 'Transfer').' '.\App\Support\Format::rupiah($p->amount)"
                                    :subtitle="\App\Support\Format::date($p->transfer_date).($p->reject_reason ? ' · '.$p->reject_reason : '')"
                                    wrap>
                                    <x-slot:leading>
                                        <x-icon :name="$p->method === 'cash' ? 'banknote' : 'receipt'" class="w-5 h-5 text-[var(--text-2)] shrink-0" />
                                    </x-slot:leading>
                                    <x-slot:trailing>
                                        <x-badge :tone="$payTone[$p->status] ?? 'neutral'">{{ $payLabel[$p->status] ?? $p->status }}</x-badge>
                                    </x-slot:trailing>
                                </x-list-row>
                            @endforeach
                        </x-list>
                    </x-card>
                </x-section>
            @endif
        </main>

        @if($invoice->status === 'open')
            <x-action-bar>
                @if($pending)
                    <a href="{{ route('owner.verify.index', ['bayar' => $pending->id]) }}" class="oke-btn oke-btn-primary w-full">
                        Cek bukti bayar
                    </a>
                @else
                    <button type="button" @click="cashOpen = true" class="oke-btn oke-btn-primary w-full">
                        <x-icon name="banknote" class="w-4 h-4" /> Catat bayar tunai
                    </button>
                @endif
            </x-action-bar>
        @endif

        <div x-show="cashOpen" x-cloak class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/40 p-4" role="dialog" aria-modal="true">
            <div @click.outside="cashOpen = false" class="w-full max-w-[420px] rounded-[var(--r-xl)] bg-[var(--surface)] p-5 border border-[var(--border)] shadow-2xl">
                <h3 class="text-[18px] font-bold">Catat bayar tunai</h3>
                <p class="text-[13.5px] text-[var(--text-2)] mt-1">Untuk penghuni yang membayar langsung. Tagihan akan ditandai lunas.</p>

                <form method="POST" action="{{ route('owner.bills.cash', $invoice) }}" class="mt-4 flex flex-col gap-4">
                    @csrf
                    <x-field label="Tanggal diterima" for="paid_date">
                        <input id="paid_date" name="paid_date" type="date" max="{{ $today->toDateString() }}" value="{{ $today->toDateString() }}" class="oke-input" required>
                    </x-field>

                    @if($fee > 0)
                        <label class="flex items-start justify-between gap-3 cursor-pointer p-3 rounded-[var(--r-md)] bg-[var(--surface-sunken)]">
                            <span>
                                <b class="block text-[14px]">Hapuskan denda</b>
                                <small class="text-[12.5px] text-[var(--text-3)]">Denda {{ \App\Support\Format::rupiah($fee) }} tidak ditagihkan.</small>
                            </span>
                            <input type="checkbox" name="waive_late_fee" value="1" x-model="waive" class="mt-1 w-5 h-5 accent-[var(--accent)]">
                        </label>
                    @endif

                    <div class="flex gap-2.5">
                        <button type="button" @click="cashOpen = false" class="oke-btn oke-btn-secondary flex-1">Batal</button>
                        <button type="submit" class="oke-btn oke-btn-primary flex-1" x-text="'Lunas ' + fmt(base + (waive ? 0 : fee))"></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.owner>
