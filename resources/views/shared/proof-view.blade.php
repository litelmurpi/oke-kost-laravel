@props(['payment', 'property'])

@if($payment->proof_path)
    @php $isPdf = str_ends_with(strtolower($payment->proof_path), '.pdf'); @endphp
    <x-card flush>
        @if($isPdf)
            <div class="p-4 flex items-center justify-between gap-3">
                <div>
                    <b class="block text-[14px]">Dokumen bukti transfer (PDF)</b>
                    <small class="text-[12.5px] text-[var(--text-3)]">Diunggah {{ \App\Support\Format::date($payment->submitted_at->toDateString()) }}</small>
                </div>
                <a href="{{ route('media.proof', $payment) }}" target="_blank" class="oke-btn oke-btn-secondary oke-btn-sm">Buka PDF</a>
            </div>
        @else
            <img src="{{ route('media.proof', $payment) }}" alt="Bukti transfer" class="w-full max-h-[380px] object-contain bg-[var(--surface-sunken)]">
        @endif
    </x-card>
@elseif(is_array($payment->proof_meta))
    @php $m = $payment->proof_meta; @endphp
    <x-card sunken>
        <div class="flex flex-col gap-2 text-[13px]">
            <div class="flex items-center justify-between">
                <span class="font-bold text-[var(--accent-text)]">Struk Transfer {{ $m['bank'] ?? 'Bank' }}</span>
                <span class="mono text-[12px] text-[var(--text-3)]">REF {{ $m['ref'] ?? '-' }}</span>
            </div>
            <div class="flex items-baseline justify-between py-2 border-y border-[var(--divider)]">
                <span class="text-[var(--text-2)]">Nominal</span>
                <x-money :value="(int) ($m['amount'] ?? $payment->amount)" size="md" />
            </div>
            <div class="flex justify-between text-[12.5px] text-[var(--text-3)]">
                <span>Tujuan: {{ $property->bank_name }} · {{ $property->bank_account_holder }}</span>
                <span>{{ substr((string) ($m['at'] ?? ''), 0, 16) }}</span>
            </div>
        </div>
    </x-card>
@endif
