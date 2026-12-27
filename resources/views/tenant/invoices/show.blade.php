<x-layouts.tenant title="Rincian tagihan">
    <x-top-bar :back="route('tenant.home')" title="Rincian tagihan" :subtitle="'Kamar '.$invoice->contract->room->room_number" />

    <main class="px-5 py-4 flex-1 flex flex-col gap-5">
        @include('shared.invoice-receipt', ['invoice' => $invoice, 'today' => $today])

        @if($invoice->status === 'paid')
            <a href="{{ route('tenant.invoices.pdf', $invoice) }}" class="oke-btn oke-btn-secondary w-full">
                <x-icon name="download" class="w-4 h-4" /> Unduh Kuitansi PDF
            </a>
        @endif

        @if($last && $last->status === 'rejected' && $canPay)
            <x-callout tone="late">
                <b>Bukti ditolak:</b> {{ $last->reject_reason }}
            </x-callout>
        @endif

        @if($state === 'pending' && $last)
            <x-callout tone="pending">Bukti dikirim {{ \App\Support\Format::date($last->submitted_at->toDateString()) }}, sedang dicek pemilik.</x-callout>
            @include('shared.proof-view', ['payment' => $last, 'property' => $property])
        @endif

        @if($canPay)
            @include('shared.bank-card', ['property' => $property])
        @endif
    </main>

    @if($canPay)
        <x-action-bar>
            <a href="{{ route('tenant.invoices.pay', $invoice) }}" class="oke-btn oke-btn-primary w-full">
                <x-icon name="camera" class="w-4 h-4" /> Kirim bukti bayar
            </a>
        </x-action-bar>
    @endif
</x-layouts.tenant>
