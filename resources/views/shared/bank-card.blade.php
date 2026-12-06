@props(['property'])

<x-card>
    <div class="flex items-center justify-between gap-3">
        <div class="min-w-0">
            <small class="block text-[12px] text-[var(--text-3)]">Transfer ke {{ $property->bank_name }}</small>
            <b class="block text-[16px] mono tracking-wide">{{ \App\Support\Format::groupDigits($property->bank_account_number) }}</b>
            <span class="block text-[13px] text-[var(--text-2)]">a.n. {{ $property->bank_account_holder }}</span>
        </div>
        <button type="button"
                onclick="window.okekostCopy('{{ $property->bank_account_number }}', 'Nomor rekening disalin')"
                class="oke-btn oke-btn-secondary oke-btn-sm shrink-0">
            <x-icon name="copy" class="w-4 h-4" /> Salin
        </button>
    </div>
</x-card>
