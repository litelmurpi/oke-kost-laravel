<x-layouts.tenant :title="$ticket->code">
    <x-top-bar :back="route('tenant.tickets.index')" :title="'Keluhan '.$ticket->code" />

    <main class="px-5 py-4 flex-1 flex flex-col gap-4">
        @include('shared.ticket-thread', ['ticket' => $ticket, 'me' => 'tenant'])
    </main>

    <div class="sticky bottom-0 z-20 px-5 py-3 bg-[var(--bg)]/95 backdrop-blur border-t border-[var(--border)] flex flex-col gap-2">
        @if($ticket->status === 'done')
            <form method="POST" action="{{ route('tenant.tickets.update', $ticket) }}" class="flex">
                @csrf
                <input type="hidden" name="reopen" value="1">
                <button type="submit" class="oke-btn oke-btn-secondary oke-btn-sm">
                    <x-icon name="rotate-ccw" class="w-4 h-4" /> Masih bermasalah? Buka kembali
                </button>
            </form>
        @endif

        <form method="POST" action="{{ route('tenant.tickets.update', $ticket) }}" class="flex gap-2">
            @csrf
            <input type="text" name="message" maxlength="500" placeholder="Tulis balasan untuk pemilik..." class="oke-input flex-1" required>
            <button type="submit" class="oke-btn oke-btn-primary w-12 px-0" aria-label="Kirim pesan">
                <x-icon name="send" class="w-4 h-4" />
            </button>
        </form>
    </div>
</x-layouts.tenant>
