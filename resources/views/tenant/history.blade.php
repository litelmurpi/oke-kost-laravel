<x-layouts.tenant title="Riwayat" :tabs="true">
    @php
        $onTimePct = $paid->count() > 0 ? round(($onTime / $paid->count()) * 100) : 100;
    @endphp
    <x-page-hero
        :eyebrow="$room && $contract ? 'Kamar '.$room->room_number.' · sejak '.\App\Support\Format::monthShort($contract->start_date) : null"
        title="Riwayat" />

    <main class="px-5 pb-8 flex flex-col gap-5">
        @if($invoices->isEmpty())
            <x-card>
                <x-empty-state icon="book-open" title="Belum ada tagihan" description="Riwayat pembayaranmu akan tercatat di sini." />
            </x-card>
        @else
            <div class="grid grid-cols-2 gap-3.5">
                <x-kpi-tile
                    tone="mint"
                    :label="'Dibayar Tahun '.$year"
                    :value="\App\Support\Format::rupiah($paidThisYear)"
                    :sub="$paid->count().' tagihan lunas'"
                    chart="sparkline" />

                <x-kpi-tile
                    tone="sky"
                    label="Ketepatan Bayar"
                    :value="$onTime.'/'.$paid->count()"
                    sub="Lunas tepat waktu"
                    chart="ring"
                    :percent="$onTimePct" />
            </div>

            @foreach($byYear as $yr => $items)
                <x-section :title="(string) $yr">
                    <x-card flush>
                        <x-list>
                            @foreach($items as $inv)
                                @php
                                    $st = $billing->invoiceState($inv, $today);
                                    $tot = $billing->total($inv, $inv->contract->room->property, $today);
                                    $stTone = match($st) { 'paid' => 'ok', 'pending' => 'pending', 'late' => 'late', default => 'neutral' };
                                    $stLbl = match($st) { 'paid' => 'Lunas', 'pending' => 'Menunggu dicek', 'late' => 'Terlambat', default => 'Belum dibayar' };
                                    $refDate = $inv->paid_at ?? $inv->due_date;
                                    $sub = $st === 'paid'
                                        ? ($billing->paidOnTime($inv) ? 'Tepat waktu' : 'Terlambat')
                                        : 'Tempo '.\App\Support\Format::dateShort($inv->due_date);
                                @endphp
                                <x-list-row :href="route('tenant.invoices.show', $inv)" :title="$billing->invoicePeriodLabel($inv, $inv->contract->cycle_months)" :subtitle="$sub">
                                    <x-slot:leading>
                                        <span class="w-10 h-10 rounded-[12px] cb-well flex flex-col items-center justify-center leading-tight shrink-0">
                                            <b class="num text-[14px]">{{ $refDate->day }}</b>
                                            <small class="text-[10px] text-[var(--cb-faint)]">{{ explode(' ', \App\Support\Format::monthShort($refDate))[0] }}</small>
                                        </span>
                                    </x-slot:leading>
                                    <x-slot:trailing>
                                        <div class="flex flex-col items-end gap-1">
                                            <x-money :value="$tot" size="sm" />
                                            <x-status-dot :tone="$stTone" :label="$stLbl" />
                                        </div>
                                    </x-slot:trailing>
                                </x-list-row>
                            @endforeach
                        </x-list>
                    </x-card>
                </x-section>
            @endforeach
        @endif
    </main>
</x-layouts.tenant>
