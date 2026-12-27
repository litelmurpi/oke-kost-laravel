@props(['property'])

<div class="cb-tile cb-mint p-5">
    <div class="flex items-center justify-between gap-3">
        <div class="min-w-0">
            <small class="block text-[11.5px] font-bold uppercase tracking-wider text-[var(--cb-muted)]">Transfer ke {{ $property->bank_name }}</small>
            <b class="block text-[20px] num tracking-wide mt-0.5">{{ \App\Support\Format::groupDigits($property->bank_account_number) }}</b>
            <span class="block text-[13px] text-[var(--cb-muted)] mt-0.5">a.n. {{ $property->bank_account_holder }}</span>
        </div>
        <button type="button"
                onclick="window.okekostCopy('{{ $property->bank_account_number }}', 'Nomor rekening disalin')"
                class="cb-btn cb-btn-sm bg-white/80 text-[#14202a] hover:bg-white shrink-0">
            <x-icon name="copy" class="w-4 h-4" /> Salin
        </button>
    </div>
</div>
