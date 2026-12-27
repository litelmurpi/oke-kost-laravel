<x-layouts.tenant title="Riwayat" :tabs="true">
    <x-page-hero
        :eyebrow="$room && $contract ? 'Kamar '.$room->room_number.' · sejak '.\App\Support\Format::monthShort($contract->start_date) : null"
        title="Riwayat" />

    <main class="px-5 pb-8 flex flex-col gap-5">
        @if($invoices->isEmpty())
            <x-empty-state icon="book-open" title="Belum ada tagihan" description="Riwayat pembayaranmu akan tercatat di sini." />
        @else
            <x-card>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <x-money :value="$paidThisYear" size="lg" />
                        <span class="block text-[12.5px] text-[var(--text-3)] mt-0.5">Dibayar tahun {{ $year }}</span>
                    </div>
                    <div>
                        <span class="num text-[24px] font-semibold block">{{ $onTime }}/{{ $paid->count() }}</span>
                        <span class="block text-[12.5px] text-[var(--text-3)] mt-0.5">Tepat waktu</span>
                    </div>
                </div>
            </x-card>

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
                                        <span class="w-10 h-10 rounded-[10px] bg-[var(--surface-sunken)] flex flex-col items-center justify-center leading-tight shrink-0">
                                            <b class="text-[14px]">{{ $refDate->day }}</b>
                                            <small class="text-[10px] text-[var(--text-3)]">{{ explode(' ', \App\Support\Format::monthShort($refDate))[0] }}</small>
                                        </span>
                                    </x-slot:leading>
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
            @endforeach
        @endif
    </main>
</x-layouts.tenant>
