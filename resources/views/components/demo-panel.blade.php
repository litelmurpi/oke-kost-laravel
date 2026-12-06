@props(['showAccounts' => true])

@if(config('okekost.demo'))
@php
    $today = \App\Support\Clock::today();
    $demoAccounts = [
        ['email' => 'ratna@okekost.id', 'name' => 'Ratna Ayuningtyas', 'role' => 'Pemilik'],
        ['email' => 'condro@okekost.id', 'name' => 'Condro Sudjarwo', 'role' => 'Pemilik'],
        ['email' => 'dimas@okekost.id', 'name' => 'Dimas Pratama', 'role' => 'Penghuni'],
        ['email' => 'admin@okekost.id', 'name' => 'Admin OkeKost', 'role' => 'Admin'],
    ];
    $currentEmail = auth()->user()?->email;
@endphp
<div class="flex flex-col gap-4" x-data="{ confirmReset: false }">
    <div class="flex flex-col gap-2">
        <span class="text-[11px] font-bold uppercase tracking-wider text-[var(--text-3)]">Tanggal simulasi</span>
        <div class="px-3 py-2 rounded-[var(--r-md)] bg-[var(--surface-sunken)] text-[14px]">
            <b>{{ \App\Support\Format::dateLong($today) }}</b>
        </div>
        <div class="grid grid-cols-3 gap-1.5">
            <form method="POST" action="{{ route('demo.shift') }}">
                @csrf
                <input type="hidden" name="days" value="1">
                <button type="submit" class="oke-btn oke-btn-secondary oke-btn-sm w-full">+1 hari</button>
            </form>
            <form method="POST" action="{{ route('demo.shift') }}">
                @csrf
                <input type="hidden" name="days" value="7">
                <button type="submit" class="oke-btn oke-btn-secondary oke-btn-sm w-full">+7 hari</button>
            </form>
            <form method="POST" action="{{ route('demo.shift') }}">
                @csrf
                <input type="hidden" name="months" value="1">
                <button type="submit" class="oke-btn oke-btn-secondary oke-btn-sm w-full">+1 bulan</button>
            </form>
        </div>
        <small class="text-[12px] text-[var(--text-3)]">Majukan tanggal untuk melihat tagihan terbit otomatis & denda berjalan.</small>
    </div>

    @if($showAccounts)
        <div class="flex flex-col gap-2">
            <span class="text-[11px] font-bold uppercase tracking-wider text-[var(--text-3)]">Masuk sebagai</span>
            <div class="flex flex-col gap-1.5">
                @foreach($demoAccounts as $acc)
                    <form method="POST" action="{{ route('demo.switch') }}">
                        @csrf
                        <input type="hidden" name="email" value="{{ $acc['email'] }}">
                        <button type="submit"
                            class="w-full flex items-center gap-2.5 p-2 rounded-[var(--r-md)] border text-left transition-colors {{ $currentEmail === $acc['email'] ? 'border-[var(--accent)] bg-[var(--accent-soft)]' : 'border-[var(--border)] bg-[var(--surface)] hover:bg-[var(--surface-hover)]' }}"
                            aria-current="{{ $currentEmail === $acc['email'] ? 'true' : 'false' }}">
                            <x-avatar :name="$acc['name']" size="sm" />
                            <span class="min-w-0 flex-1">
                                <b class="block text-[13px] truncate">{{ $acc['name'] }}</b>
                                <small class="block text-[11.5px] text-[var(--text-3)]">{{ $acc['role'] }}</small>
                            </span>
                        </button>
                    </form>
                @endforeach
            </div>
        </div>
    @endif

    <button type="button" @click="confirmReset = true" class="oke-btn oke-btn-danger oke-btn-sm w-full">
        Reset data demo
    </button>

    <div x-show="confirmReset" x-cloak class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/40 p-4" role="dialog" aria-modal="true">
        <div @click.outside="confirmReset = false" class="w-full max-w-[420px] rounded-[var(--r-xl)] bg-[var(--surface)] p-5 shadow-2xl border border-[var(--border)]">
            <h3 class="text-[18px] font-bold">Reset data demo?</h3>
            <p class="text-[14px] text-[var(--text-2)] mt-1">Semua perubahan (tagihan, pembayaran, keluhan, kamar) dikembalikan ke data contoh awal dan kamu akan keluar.</p>
            <div class="flex gap-2.5 mt-5">
                <button type="button" @click="confirmReset = false" class="oke-btn oke-btn-secondary flex-1">Batal</button>
                <form method="POST" action="{{ route('demo.reset') }}" class="flex-1">
                    @csrf
                    <button type="submit" class="oke-btn oke-btn-danger-solid w-full">Reset</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endif
