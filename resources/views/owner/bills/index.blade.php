<x-layouts.owner title="Tagihan" :tabs="true">
    <x-page-hero title="Tagihan">
        <x-slot:eyebrow>
            @include('owner.partials.property-switcher', ['properties' => $properties, 'property' => $property])
        </x-slot:eyebrow>
    </x-page-hero>

    <main class="px-5 pb-8 flex flex-col gap-4">
        @if(! $filterRoom && ($pendingPayments->isNotEmpty() || ($meterProg && $meterProg['remaining'] > 0)))
            <x-card flush>
                <x-list>
                    @if($pendingPayments->isNotEmpty())
                        <x-list-row
                            :href="route('owner.verify.index')"
                            :title="$pendingPayments->count().' bukti bayar perlu dicek'"
                            :subtitle="'Kamar '.$pendingPayments->map(fn($p) => $p->invoice->contract->room->room_number)->unique()->join(', ')">
                            <x-slot:leading><x-icon-tile icon="receipt" tone="pending" /></x-slot:leading>
                        </x-list-row>
                    @endif
                    @if($meterProg && $meterProg['remaining'] > 0)
                        <x-list-row
                            :href="route('owner.meter.index')"
                            title="Catat meter listrik"
                            :subtitle="$meterProg['done'].' dari '.$meterProg['total'].' kamar tercatat bulan ini'">
                            <x-slot:leading><x-icon-tile icon="zap" tone="ok" /></x-slot:leading>
                        </x-list-row>
                    @endif
                </x-list>
            </x-card>
        @endif

        @if($filterRoom)
            <div class="flex items-center justify-between gap-3">
                <p class="font-semibold">Kamar {{ $filterRoom->room_number }}</p>
                <a href="{{ route('owner.bills.index') }}" class="text-[13px] font-semibold text-[var(--accent-text)] inline-flex items-center gap-1 hover:underline">
                    <x-icon name="x" class="w-4 h-4" /> Semua kamar
                </a>
            </div>
        @endif

        @php
            $billTabs = [
                ['id' => 'open', 'label' => 'Belum bayar', 'count' => $counts['open'], 'active' => $filter === 'open', 'href' => route('owner.bills.index', array_filter(['status' => 'open', 'kamar' => $filterRoom?->id]))],
                ['id' => 'late', 'label' => 'Terlambat', 'count' => $counts['late'], 'active' => $filter === 'late', 'href' => route('owner.bills.index', array_filter(['status' => 'late', 'kamar' => $filterRoom?->id]))],
                ['id' => 'pending', 'label' => 'Dicek', 'count' => $counts['pending'], 'active' => $filter === 'pending', 'href' => route('owner.bills.index', array_filter(['status' => 'pending', 'kamar' => $filterRoom?->id]))],
                ['id' => 'paid', 'label' => 'Lunas', 'count' => $counts['paid'], 'active' => $filter === 'paid', 'href' => route('owner.bills.index', array_filter(['status' => 'paid', 'kamar' => $filterRoom?->id]))],
                ['id' => 'all', 'label' => 'Semua', 'active' => $filter === 'all', 'href' => route('owner.bills.index', array_filter(['status' => 'all', 'kamar' => $filterRoom?->id]))],
            ];
        @endphp
        <x-segmented label="Filter tagihan" :items="$billTabs" />

        @if(in_array($filter, ['open', 'late'], true) && $lateCount > 0)
            <p class="text-[13px] text-[var(--text-2)]">
                {{ $lateCount }} tagihan terlambat · total <b class="text-[var(--late)]">{{ \App\Support\Format::rupiah($lateTotal) }}</b> termasuk denda
            </p>
        @endif

        @if($shown->isEmpty())
            <x-empty-state
                icon="receipt"
                :title="match($filter) { 'open' => 'Semua tagihan sudah dibayar', 'late' => 'Tidak ada tagihan terlambat', 'pending' => 'Tidak ada bukti yang menunggu', default => 'Belum ada tagihan' }"
                :description="$filter === 'open' ? 'Tagihan baru terbit otomatis sebelum jatuh tempo tiap penghuni.' : null" />
        @else
            @foreach($groups as $g)
                <x-section :title="$filter === 'open' ? '' : $g['label']">
                    <x-card flush>
                        <x-list>
                            @foreach($g['items'] as $v)
                                @php
                                    $inv = $v['invoice'];
                                    $st = $v['state'];
                                    $rel = \App\Support\Format::relativeDue($inv->due_date, $today);
                                    $stTone = match($st) { 'paid' => 'ok', 'pending' => 'pending', 'late' => 'late', default => 'neutral' };
                                    $stLbl = match($st) { 'paid' => 'Lunas', 'pending' => 'Menunggu dicek', 'late' => 'Terlambat', default => 'Belum dibayar' };
                                    $sub = in_array($st, ['due', 'late'], true)
                                        ? $rel['label'].' · tempo '.\App\Support\Format::dateShort($inv->due_date)
                                        : $billing->invoicePeriodLabel($inv, $v['contract']->cycle_months).' · tempo '.\App\Support\Format::dateShort($inv->due_date);
                                @endphp
                                <x-list-row :href="route('owner.bills.show', $inv)" :title="\App\Support\Format::shortName($v['tenant']->name)" :subtitle="$sub">
                                    <x-slot:leading>
                                        <span class="w-9 h-9 rounded-[10px] grid place-items-center bg-[var(--surface-sunken)] num font-semibold text-[14px] shrink-0">{{ $v['room']->room_number }}</span>
                                    </x-slot:leading>
                                    <x-slot:trailing>
                                        <div class="flex flex-col items-end gap-1">
                                            <x-money :value="$v['total']" size="sm" />
                                            @if($filter === 'all')
                                                <x-badge :tone="$stTone">{{ $stLbl }}</x-badge>
                                            @endif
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
</x-layouts.owner>
