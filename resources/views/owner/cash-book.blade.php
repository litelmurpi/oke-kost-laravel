<x-layouts.owner title="Buku kas">
    <x-top-bar :back="route('owner.more')" title="Buku kas" :subtitle="$property->name" />
    <main class="px-5 py-4 flex flex-col gap-5">
        <form method="GET" action="{{ route('owner.cash-book') }}" class="flex items-end gap-2">
            <div class="flex-1">
                <x-field label="Pilih bulan" for="bulan">
                    <input id="bulan" name="bulan" type="month" value="{{ $month }}" class="oke-input">
                </x-field>
            </div>
            <button type="submit" class="oke-btn oke-btn-secondary">Tampilkan</button>
        </form>

        <div class="grid grid-cols-2 gap-3.5">
            <x-kpi-tile
                tone="mint"
                label="Pendapatan Bersih"
                :value="\App\Support\Format::rupiah($book['totalIncome'])"
                :sub="$book['entries']->count().' transaksi lunas'"
                chart="sparkline" />
            <x-kpi-tile
                tone="sky"
                label="Sewa & Listrik"
                :value="\App\Support\Format::rupiah($book['totalRent'] + $book['totalElectricity'])"
                :sub="'Iuran '.\App\Support\Format::rupiahShort($book['totalFees']).' · Denda '.\App\Support\Format::rupiahShort($book['totalLateFee'])"
                chart="bars"
                :points="[max(1, $book['totalFees']), max(1, $book['totalElectricity']), max(1, $book['totalRent'])]" />
        </div>

        <x-callout tone="info">
            Buku kas mencatat pendapatan sewa, iuran, listrik, & denda dari tagihan berstatus <b>Lunas</b> secara otomatis tanpa entri ulang. <b>Deposit</b> dipisahkan sebagai dana jaminan.
        </x-callout>

        <x-section :title="'Ringkasan '.\App\Support\Format::month($month.'-01')">
            <x-card>
                <x-desc-list :items="[
                    ['label' => 'Sewa kamar', 'value' => \App\Support\Format::rupiah($book['totalRent'])],
                    ['label' => 'Iuran rutin & tambahan', 'value' => \App\Support\Format::rupiah($book['totalFees'])],
                    ['label' => 'Listrik (kWh)', 'value' => \App\Support\Format::rupiah($book['totalElectricity'])],
                    ['label' => 'Denda keterlambatan', 'value' => \App\Support\Format::rupiah($book['totalLateFee'])],
                    ['label' => 'Total pendapatan bersih', 'value' => \App\Support\Format::rupiah($book['totalIncome']), 'variant' => 'total'],
                ]" />
            </x-card>
        </x-section>

        @if($book['totalDepositIn'] > 0 || $book['totalDepositRefund'] > 0)
            <x-section title="Mutasi deposit (terpisah dari pendapatan)">
                <x-card>
                    <x-desc-list :items="[
                        ['label' => 'Deposit diterima (check-in)', 'value' => \App\Support\Format::rupiah($book['totalDepositIn'])],
                        ['label' => 'Deposit dikembalikan (check-out)', 'value' => '−'.\App\Support\Format::rupiah($book['totalDepositRefund']), 'variant' => 'neg'],
                    ]" />
                </x-card>
            </x-section>
        @endif

        <x-section title="Rincian transaksi masuk">
            @if($book['entries']->isNotEmpty())
                <x-card flush>
                    <x-list>
                        @foreach($book['entries'] as $entry)
                            @php
                                $inv = $entry['invoice'];
                                $via = match($entry['via']) {
                                    'cash' => 'Tunai',
                                    'deposit' => 'Potong deposit',
                                    default => 'Transfer',
                                };
                                $sub = \App\Support\Format::date($entry['date']).' · '.$via.($entry['deposit_amount'] > 0 ? ' · +Deposit '.\App\Support\Format::rupiah($entry['deposit_amount']) : '');
                            @endphp
                            <x-list-row
                                :href="route('owner.bills.show', $inv)"
                                :title="'Kamar '.$entry['room']->room_number.' · '.\App\Support\Format::shortName($entry['tenant']->name)"
                                :subtitle="$sub">
                                <x-slot:trailing>
                                    <x-money :value="$entry['operating_amount']" size="sm" />
                                </x-slot:trailing>
                            </x-list-row>
                        @endforeach
                    </x-list>
                </x-card>
            @else
                <x-empty-state icon="wallet" title="Belum ada pemasukan di bulan ini" description="Pembayaran tagihan yang sudah lunas pada bulan ini akan tampil otomatis di sini." />
            @endif
        </x-section>
    </main>
</x-layouts.owner>
