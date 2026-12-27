<x-layouts.owner title="Keluhan" :tabs="true">
    @php
        $ticketTabs = [
            ['id' => 'open', 'label' => 'Aktif', 'count' => $counts['open'], 'active' => $filter === 'open', 'href' => route('owner.tickets.index', ['status' => 'open'])],
            ['id' => 'new', 'label' => 'Baru', 'count' => $counts['new'], 'active' => $filter === 'new', 'href' => route('owner.tickets.index', ['status' => 'new'])],
            ['id' => 'in_progress', 'label' => 'Diproses', 'count' => $counts['in_progress'], 'active' => $filter === 'in_progress', 'href' => route('owner.tickets.index', ['status' => 'in_progress'])],
            ['id' => 'done', 'label' => 'Selesai', 'count' => $counts['done'], 'active' => $filter === 'done', 'href' => route('owner.tickets.index', ['status' => 'done'])],
        ];
    @endphp

    <x-page-hero title="Keluhan">
        <x-slot:eyebrow>
            @include('owner.partials.property-switcher', ['properties' => $properties, 'property' => $property])
        </x-slot:eyebrow>
    </x-page-hero>

    <main class="px-5 pb-8 flex flex-col gap-4">
        <x-segmented label="Filter keluhan" :items="$ticketTabs" />

        @if($shown->isEmpty())
            <x-card>
                <x-empty-state icon="message-square" title="Tidak ada keluhan" description="Keluhan dari penghuni akan tampil di sini." />
            </x-card>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach($shown as $t)
                    @php
                        $room = $t->contract->room;
                        $tenant = $t->contract->tenant;
                        $stTone = match($t->status) { 'new' => 'late', 'in_progress' => 'info', 'done' => 'ok', default => 'neutral' };
                        $stLbl = \App\Services\TicketService::STATUS_LABELS[$t->status];
                        $catLbl = \App\Services\TicketService::CATEGORY_LABELS[$t->category];
                        $lastMsg = $t->updates->whereNotNull('message')->last();
                    @endphp
                    <a href="{{ route('owner.tickets.show', $t) }}" class="oke-ticket">
                        <span class="oke-ticket-stub">
                            <small class="text-[10px] uppercase tracking-wider text-[var(--cb-faint)]">Kamar</small>
                            <b class="num text-[18px]">{{ $room->room_number }}</b>
                            <span class="mono text-[10px] text-[var(--cb-faint)] truncate max-w-full">{{ $t->code }}</span>
                        </span>
                        <span class="p-3.5 flex-1 min-w-0 flex flex-col gap-1">
                            <span class="font-semibold text-[15px] text-[var(--cb-text)] truncate">{{ $t->title }}</span>
                            <span class="text-[12px] text-[var(--cb-faint)]">{{ $catLbl }} · {{ explode(' ', $tenant->name)[0] }} · {{ \App\Support\Format::ago($t->created_at) }}</span>
                            @if($lastMsg)
                                <span class="text-[12.5px] text-[var(--cb-muted)] truncate">{{ $lastMsg->author_role === 'owner' ? 'Kamu: ' : '' }}{{ $lastMsg->message }}</span>
                            @endif
                            <span class="mt-1"><x-status-dot :tone="$stTone" :label="$stLbl" /></span>
                        </span>
                    </a>
                @endforeach
            </div>
        @endif
    </main>
</x-layouts.owner>
