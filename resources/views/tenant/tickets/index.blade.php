<x-layouts.tenant title="Keluhan" :tabs="true">
    <x-page-hero title="Keluhan">
        @if($hasActive)
            <x-slot:actions>
                <a href="{{ route('tenant.tickets.create') }}" class="w-11 h-11 rounded-[var(--r-md)] grid place-items-center bg-[var(--surface)] border border-[var(--border)] shadow-xs hover:bg-[var(--surface-hover)]" aria-label="Laporkan keluhan baru">
                    <x-icon name="plus" class="w-5 h-5" />
                </a>
            </x-slot:actions>
        @endif
    </x-page-hero>

    <main class="px-5 pb-8 flex flex-col gap-3">
        @if($tickets->isEmpty())
            <x-empty-state icon="message-square" title="Belum ada keluhan" description="Ada kerusakan atau kendala di kos? Kirim laporan ke pemilik di sini.">
                @if($hasActive)
                    <x-slot:action>
                        <a href="{{ route('tenant.tickets.create') }}" class="oke-btn oke-btn-primary">Laporkan masalah</a>
                    </x-slot:action>
                @endif
            </x-empty-state>
        @else
            @foreach($tickets as $t)
                @php
                    $room = $t->contract->room;
                    $stTone = match($t->status) { 'new' => 'late', 'in_progress' => 'info', 'done' => 'ok', default => 'neutral' };
                    $stLbl = \App\Services\TicketService::STATUS_LABELS[$t->status];
                    $catLbl = \App\Services\TicketService::CATEGORY_LABELS[$t->category];
                    $lastMsg = $t->updates->whereNotNull('message')->last();
                @endphp
                <a href="{{ route('tenant.tickets.show', $t) }}" class="oke-ticket">
                    <span class="oke-ticket-stub">
                        <small class="text-[10px] uppercase tracking-wider text-[var(--text-3)]">Kamar</small>
                        <b class="num text-[18px]">{{ $room->room_number }}</b>
                        <span class="mono text-[10px] text-[var(--text-3)] truncate max-w-full">{{ $t->code }}</span>
                    </span>
                    <span class="p-3 flex-1 min-w-0 flex flex-col gap-1">
                        <span class="font-semibold text-[15px] text-[var(--text)] truncate">{{ $t->title }}</span>
                        <span class="text-[12px] text-[var(--text-3)]">{{ $catLbl }} · {{ \App\Support\Format::ago($t->created_at) }}</span>
                        @if($lastMsg)
                            <span class="text-[12.5px] text-[var(--text-2)] truncate">{{ $lastMsg->author_role === 'owner' ? 'Pemilik: ' : '' }}{{ $lastMsg->message }}</span>
                        @endif
                        <span class="mt-0.5"><x-badge :tone="$stTone">{{ $stLbl }}</x-badge></span>
                    </span>
                </a>
            @endforeach
        @endif
    </main>
</x-layouts.tenant>
