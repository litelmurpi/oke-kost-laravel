@props(['title' => 'Penghuni', 'tabs' => false])

@php
    $tenant = auth()->user()?->tenant;
    $needsPay = 0;
    if ($tenant) {
        $today = \App\Support\Clock::today();
        $openInv = \App\Models\Invoice::whereHas('contract', fn($q) => $q->where('tenant_id', $tenant->id))
            ->where('status', 'open')
            ->with('payments')
            ->orderBy('due_date')
            ->first();
        if ($openInv) {
            $state = app(\App\Services\BillingService::class)->invoiceState($openInv, $today);
            if (in_array($state, ['due', 'late'], true)) {
                $needsPay = 1;
            }
        }
    }
@endphp

<x-layouts.app :title="$title" :wide="true">
    <div class="flex-1 flex flex-col {{ $tabs ? 'pb-28 lg:pb-8' : '' }}">
        {{ $slot }}
    </div>
    @if($tabs)
        <x-tab-bar label="Navigasi penghuni" :items="[
            ['href' => route('tenant.home'), 'label' => 'Tagihan', 'icon' => 'receipt', 'active' => request()->routeIs('tenant.home'), 'badge' => $needsPay],
            ['href' => route('tenant.history'), 'label' => 'Riwayat', 'icon' => 'book-open', 'active' => request()->routeIs('tenant.history')],
            ['href' => route('tenant.tickets.index'), 'label' => 'Keluhan', 'icon' => 'message-square', 'active' => request()->routeIs('tenant.tickets.*')],
            ['href' => route('tenant.account'), 'label' => 'Akun', 'icon' => 'user', 'active' => request()->routeIs('tenant.account')],
        ]" />
    @endif
</x-layouts.app>
