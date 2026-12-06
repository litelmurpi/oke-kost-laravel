@props(['ticket', 'me'])

@php
    $room = $ticket->contract->room;
    $tenant = $ticket->contract->tenant;
    $statusLabel = \App\Services\TicketService::STATUS_LABELS[$ticket->status] ?? $ticket->status;
    $catLabel = \App\Services\TicketService::CATEGORY_LABELS[$ticket->category] ?? $ticket->category;
    $statusTone = match($ticket->status) {
        'new' => 'late',
        'in_progress' => 'info',
        'done' => 'ok',
        default => 'neutral',
    };
    $catIcon = match($ticket->category) {
        'air' => 'droplet',
        'listrik' => 'lightbulb',
        'internet' => 'wifi',
        'kebersihan' => 'sparkles',
        'fasilitas' => 'wrench',
        default => 'ellipsis',
    };
@endphp

<div class="flex flex-col gap-2">
    <h2 class="text-[19px] font-bold text-[var(--text)]">{{ $ticket->title }}</h2>
    <div class="flex flex-wrap items-center gap-2 text-[13px] text-[var(--text-3)]">
        <x-badge :tone="$statusTone">{{ $statusLabel }}</x-badge>
        <span class="inline-flex items-center gap-1">
            <x-icon :name="$catIcon" class="w-3.5 h-3.5" /> {{ $catLabel }}
        </span>
        <span class="mono">{{ $ticket->code }} · Kamar {{ $room->room_number }}</span>
    </div>
</div>

<x-card>
    <p class="text-[12px] text-[var(--text-3)] mb-1.5">
        {{ $me === 'owner' ? $tenant->name : 'Kamu' }} · {{ \App\Support\Format::date($ticket->created_at->toDateString()) }}, {{ $ticket->created_at->format('H.i') }}
    </p>
    <p class="text-[14.5px] leading-relaxed text-[var(--text)]">{{ $ticket->description }}</p>
    @if(! empty($ticket->photos))
        <div class="grid grid-cols-3 gap-2 mt-3">
            @foreach($ticket->photos as $idx => $path)
                <a href="{{ route('media.ticket', [$ticket, $idx]) }}" target="_blank" class="block rounded-[var(--r-sm)] overflow-hidden border border-[var(--border)]">
                    <img src="{{ route('media.ticket', [$ticket, $idx]) }}" alt="Foto keluhan {{ $idx + 1 }}" class="w-full h-24 object-cover">
                </a>
            @endforeach
        </div>
    @endif
</x-card>

@if($ticket->updates->isNotEmpty())
    <div class="flex flex-col gap-3" aria-label="Riwayat tanggapan">
        @foreach($ticket->updates as $u)
            @if($u->status_after)
                <p class="text-[12.5px] text-[var(--text-3)] flex items-center gap-1.5 self-center">
                    <x-icon :name="$u->status_after === 'done' ? 'circle-check' : ($u->status_after === 'in_progress' ? 'play' : 'rotate-ccw')" class="w-3.5 h-3.5" />
                    {{ $u->author_role === 'owner' ? 'Pemilik' : explode(' ', $tenant->name)[0] }}
                    mengubah status ke {{ \App\Services\TicketService::STATUS_LABELS[$u->status_after] ?? $u->status_after }}
                    · {{ \App\Support\Format::ago($u->created_at) }}
                </p>
            @endif
            @if($u->message)
                @php $isMe = $u->author_role === $me; @endphp
                <div class="flex flex-col max-w-[85%] {{ $isMe ? 'self-end items-end' : 'self-start items-start' }}">
                    <div class="px-3.5 py-2.5 rounded-[var(--r-md)] text-[14px] {{ $isMe ? 'bg-[var(--accent)] text-[var(--on-accent)]' : 'bg-[var(--surface)] border border-[var(--border)] text-[var(--text)]' }}">
                        {{ $u->message }}
                    </div>
                    <span class="text-[11.5px] text-[var(--text-3)] mt-1">
                        {{ $isMe ? 'Kamu' : ($u->author_role === 'owner' ? 'Pemilik' : explode(' ', $tenant->name)[0]) }} · {{ \App\Support\Format::ago($u->created_at) }}
                    </span>
                </div>
            @endif
        @endforeach
    </div>
@else
    <p class="text-[13px] text-[var(--text-3)] flex items-center gap-1.5">
        <x-icon name="message-square" class="w-3.5 h-3.5" />
        {{ $me === 'owner' ? 'Belum ada tanggapan. Balas agar penghuni tahu keluhannya diterima.' : 'Menunggu tanggapan pemilik.' }}
    </p>
@endif
