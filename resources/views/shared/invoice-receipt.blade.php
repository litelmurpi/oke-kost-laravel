@props(['invoice', 'today', 'title' => null])

@php
    $billing = app(\App\Services\BillingService::class);
    $contract = $invoice->contract;
    $property = $contract->room->property;
    $state = $billing->invoiceState($invoice, $today);
    $subtotal = $billing->subtotal($invoice);
    $fee = $billing->lateFee($invoice, $property, $today);
    $total = $subtotal + $fee;

    $stateLabel = match($state) {
        'paid' => 'Lunas',
        'pending' => 'Menunggu dicek',
        'late' => 'Terlambat',
        'due' => 'Belum dibayar',
        'void' => 'Dibatalkan',
        default => $state,
    };
    $stateTone = match($state) {
        'paid' => 'ok',
        'pending' => 'pending',
        'late' => 'late',
        default => 'neutral',
    };
    $dueNote = match($state) {
        'paid' => 'Lunas '.($invoice->paid_at ? \App\Support\Format::date($invoice->paid_at) : '').($invoice->paid_via === 'cash' ? ' · tunai' : ($invoice->paid_via === 'deposit' ? ' · dari deposit' : '')),
        'void' => 'Dibatalkan',
        'pending' => 'Bukti bayar sedang dicek',
        default => 'Jatuh tempo '.\App\Support\Format::date($invoice->due_date).' · '.\App\Support\Format::relativeDue($invoice->due_date, $today)['label'],
    };

    $items = $invoice->items->map(fn($it) => [
        'label' => $it->label,
        'hint' => $it->hint,
        'value' => \App\Support\Format::rupiah($it->amount),
    ])->all();

    if ($invoice->status === 'paid' && $invoice->late_fee_waived) {
        $items[] = ['label' => 'Denda keterlambatan', 'hint' => 'Dihapuskan pemilik', 'value' => 'Rp0', 'variant' => 'muted'];
    } elseif ($fee > 0) {
        $days = $invoice->status === 'paid' ? null : $billing->lateDays($invoice, $property, $today);
        $hint = $days ? "{$days} hari × ".\App\Support\Format::rupiah($property->late_fee_per_day).($invoice->status === 'open' ? ' · bertambah tiap hari' : '') : null;
        $items[] = ['label' => 'Denda keterlambatan', 'hint' => $hint, 'value' => \App\Support\Format::rupiah($fee), 'variant' => 'late'];
    }

    $items[] = ['label' => 'Total', 'value' => \App\Support\Format::rupiah($total), 'variant' => 'total'];
@endphp

<article class="oke-receipt" aria-label="Rincian {{ $invoice->code }}">
    <div class="p-5 flex flex-col gap-2">
        <div class="flex items-center justify-between text-[12px] text-[var(--text-3)] mono">
            <span>{{ $invoice->code }}</span>
            <span>Terbit {{ \App\Support\Format::date($invoice->issue_date) }}</span>
        </div>
        <h2 class="text-[17px] font-bold text-[var(--text)]">{{ $title ?? $billing->invoiceTitle($invoice, $contract->cycle_months) }}</h2>
        <div class="py-1">
            <x-money :value="$total" size="xl" />
        </div>
        <div class="flex flex-wrap items-center gap-2 text-[13px] text-[var(--text-2)]">
            <x-badge :tone="$stateTone">{{ $stateLabel }}</x-badge>
            <span>{{ $dueNote }}</span>
        </div>
    </div>
    <div class="oke-receipt-perf" aria-hidden="true"></div>
    <div class="p-5">
        <x-desc-list :items="$items" />
    </div>
    @isset($footer)
        <div class="px-5 pb-4 pt-2 border-t border-[var(--divider)]">{{ $footer }}</div>
    @endisset
</article>
