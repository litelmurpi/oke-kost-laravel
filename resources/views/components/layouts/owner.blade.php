@props(['title' => 'Pemilik', 'tabs' => false])

@php
    $owner = auth()->user()?->owner;
    $prop = $owner ? \App\Support\OwnerContext::activeProperty(request(), $owner) : null;
    $pendingCount = $prop ? \App\Models\Payment::where('status', 'pending')
        ->whereHas('invoice.contract.room', fn($q) => $q->where('property_id', $prop->id))
        ->count() : 0;
    $newTicketsCount = $prop ? \App\Models\Ticket::where('status', 'new')
        ->whereHas('contract.room', fn($q) => $q->where('property_id', $prop->id))
        ->count() : 0;
@endphp

<x-layouts.app :title="$title" :wide="true">
    <div class="flex-1 flex flex-col {{ $tabs ? 'pb-28 lg:pb-8' : '' }}">
        {{ $slot }}
    </div>
    @if($tabs)
        <x-tab-bar label="Navigasi pemilik" :items="[
            ['href' => route('owner.home'), 'label' => 'Beranda', 'icon' => 'house', 'active' => request()->routeIs('owner.home')],
            ['href' => route('owner.rooms.index'), 'label' => 'Kamar', 'icon' => 'key-round', 'active' => request()->routeIs('owner.rooms.*')],
            ['href' => route('owner.bills.index'), 'label' => 'Tagihan', 'icon' => 'receipt', 'active' => request()->routeIs('owner.bills.*'), 'badge' => $pendingCount],
            ['href' => route('owner.tickets.index'), 'label' => 'Keluhan', 'icon' => 'message-square', 'active' => request()->routeIs('owner.tickets.*'), 'badge' => $newTicketsCount],
            ['href' => route('owner.more'), 'label' => 'Lainnya', 'icon' => 'layout-grid', 'active' => request()->routeIs('owner.more')],
        ]" />
    @endif
</x-layouts.app>
