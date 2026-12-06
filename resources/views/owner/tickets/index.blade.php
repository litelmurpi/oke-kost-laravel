<x-layouts.owner title="Keluhan" :tabs="true">
    <x-page-hero title="Keluhan">
        <x-slot:eyebrow>
            @include('owner.partials.property-switcher', ['properties' => $properties, 'property' => $property])
        </x-slot:eyebrow>
    </x-page-hero>

    <main class="px-5 pb-8 flex flex-col gap-4">
        <div class="flex gap-1.5 overflow-x-auto pb-1" role="tablist">
            @foreach([
                'open' => ['Aktif', $counts['open']],
                'new' => ['Baru', $counts['new']],
                'in_progress' => ['Diproses', $counts['in_progress']],
                'done' => ['Selesai', $counts['done']],
            ] as $key => [$lbl, $cnt])
                <a href="{{ route('owner.tickets.index', ['status' => $key]) }}"
                   class="px-3 py-1.5 rounded-full text-[13px] font-semibold whitespace-nowrap border transition-colors {{ $filter === $key ? 'bg-[var(--accent)] text-[var(--on-accent)] border-[var(--accent)]' : 'bg-[var(--surface)] text-[var(--text-2)] border-[var(--border)] hover:bg-[var(--surface-hover)]' }}">
                    {{ $lbl }} <span class="opacity-75">{{ $cnt }}</span>
                </a>
            @endforeach
        </div>

        @if($shown->isEmpty())
            <x-empty-state icon="message-square" title="Tidak ada keluhan" description="Keluhan dari penghuni akan tampil di sini." />
        @else
            <div class="flex flex-col gap-3">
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
                            <small class="text-[10px] uppercase tracking-wider text-[var(--text-3)]">Kamar</small>
                            <b class="num text-[18px]">{{ $room->room_number }}</b>
                            <span class="mono text-[10px] text-[var(--text-3)] truncate max-w-full">{{ $t->code }}</span>
                        </span>
                        <span class="p-3 flex-1 min-w-0 flex flex-col gap-1">
                            <span class="font-semibold text-[15px] text-[var(--text)] truncate">{{ $t->title }}</span>
                            <span class="text-[12px] text-[var(--text-3)]">{{ $catLbl }} · {{ explode(' ', $tenant->name)[0] }} · {{ \App\Support\Format::ago($t->created_at) }}</span>
                            @if($lastMsg)
                                <span class="text-[12.5px] text-[var(--text-2)] truncate">{{ $lastMsg->author_role === 'owner' ? 'Kamu: ' : '' }}{{ $lastMsg->message }}</span>
                            @endif
                            <span class="mt-0.5"><x-badge :tone="$stTone">{{ $stLbl }}</x-badge></span>
                        </span>
                    </a>
                @endforeach
            </div>
        @endif
    </main>
</x-layouts.owner>
