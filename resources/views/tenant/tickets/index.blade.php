<x-layouts.tenant title="Keluhan" :tabs="true">
    <x-page-hero title="Keluhan">
        @if($hasActive)
            <x-slot:actions>
                <a href="{{ route('tenant.tickets.create') }}" class="cb-btn cb-btn-ink cb-btn-sm" aria-label="Laporkan keluhan baru">
                    <x-icon name="plus" class="w-4 h-4" />
                    <span class="hidden sm:inline">Laporkan</span>
                </a>
            </x-slot:actions>
        @endif
    </x-page-hero>

    <main class="px-5 pb-8 flex flex-col gap-3">
        @if($tickets->isEmpty())
            <x-card>
                <x-empty-state icon="message-square" title="Belum ada keluhan" description="Ada kerusakan atau kendala di kos? Kirim laporan ke pemilik di sini.">
                    @if($hasActive)
                        <x-slot:action>
                            <a href="{{ route('tenant.tickets.create') }}" class="oke-btn oke-btn-primary">Laporkan masalah</a>
                        </x-slot:action>
                    @endif
                </x-empty-state>
            </x-card>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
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
                            <small class="text-[10px] uppercase tracking-wider text-[var(--cb-faint)]">Kamar</small>
                            <b class="num text-[18px]">{{ $room->room_number }}</b>
                            <span class="mono text-[10px] text-[var(--cb-faint)] truncate max-w-full">{{ $t->code }}</span>
                        </span>
                        <span class="p-3.5 flex-1 min-w-0 flex flex-col gap-1">
                            <span class="font-semibold text-[15px] text-[var(--cb-text)] truncate">{{ $t->title }}</span>
                            <span class="text-[12px] text-[var(--cb-faint)]">{{ $catLbl }} · {{ \App\Support\Format::ago($t->created_at) }}</span>
                            @if($lastMsg)
                                <span class="text-[12.5px] text-[var(--cb-muted)] truncate">{{ $lastMsg->author_role === 'owner' ? 'Pemilik: ' : '' }}{{ $lastMsg->message }}</span>
                            @endif
                            <span class="mt-1"><x-status-dot :tone="$stTone" :label="$stLbl" /></span>
                        </span>
                    </a>
                @endforeach
            </div>
        @endif
    </main>
</x-layouts.tenant>
