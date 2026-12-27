<x-layouts.owner title="Catat meter listrik">
    @if(! $property->electricity_metered)
        <x-top-bar :back="route('owner.more')" title="Catat meter listrik" />
        <main class="px-5 py-6">
            <x-empty-state icon="zap" title="Listrik sudah termasuk sewa" :description="'Aktifkan \"Listrik dihitung per kWh\" di pengaturan '.$property->name.' untuk mencatat meter.'" />
        </main>
    @elseif(! $prog || ! $room)
        <x-top-bar :back="route('owner.bills.index')" title="Catat meter listrik" />
        <main class="px-5 py-6">
            <x-empty-state icon="zap" title="Belum ada kamar terisi" />
        </main>
    @else
        @php
            $pct = round(($prog['done'] / max(1, $prog['total'])) * 100);
            $initialVal = old('current_reading', $existing ? $existing->current_reading : '');
        @endphp
        <x-top-bar :back="route('owner.bills.index')" title="Catat meter listrik" :subtitle="'Periode '.\App\Support\Format::month($prog['period'].'-01')" />

        <div
            x-data="{
                prev: {{ (float) $prev }},
                rate: {{ (int) $property->electricity_rate_per_kwh }},
                val: @js($initialVal === '' ? '' : (float) $initialVal),
                isValid() { return this.val !== '' && !isNaN(Number(this.val)) && Number(this.val) >= this.prev; },
                kwh() { return this.isValid() ? Math.round((Number(this.val) - this.prev) * 100) / 100 : 0; },
                cost() { return Math.round(this.kwh() * this.rate); },
                digits() {
                    const n = Math.floor(this.val !== '' && !isNaN(Number(this.val)) ? Number(this.val) : this.prev);
                    return String(Math.max(0, n)).padStart(5, '0').slice(-6).split('');
                },
                fmt(n) { return 'Rp' + Math.round(n).toLocaleString('id-ID'); }
            }"
            class="flex-1 flex flex-col"
        >
            <main class="px-5 py-4 flex-1 flex flex-col gap-4">
                <div>
                    <div class="flex justify-between text-[13px] font-semibold text-[var(--text-2)] mb-1.5">
                        <span>{{ $prog['done'] }} dari {{ $prog['total'] }} kamar tercatat</span>
                        <span class="tabular">{{ $pct }}%</span>
                    </div>
                    <div class="h-2 rounded-full overflow-hidden bg-[var(--surface-sunken)]">
                        <div class="h-full bg-[var(--accent)]" style="width: {{ $pct }}%"></div>
                    </div>
                </div>

                <div class="flex gap-1.5 overflow-x-auto pb-1" role="group" aria-label="Pilih kamar">
                    @foreach($prog['rooms'] as $r)
                        @php $isDone = $prog['doneIds']->contains($r->id); $isCur = $r->id === $room->id; @endphp
                        <a href="{{ route('owner.meter.index', ['kamar' => $r->id]) }}"
                           class="px-3.5 py-1.5 rounded-full text-[13px] font-semibold mono shrink-0 transition-all {{ $isCur ? 'bg-[var(--cb-pill)] text-[var(--cb-on-pill)] shadow-xs' : ($isDone ? 'bg-[var(--cb-up-soft)] text-[var(--cb-up)]' : 'bg-[var(--cb-glass-2)] text-[var(--cb-muted)] ring-1 ring-[var(--cb-line)] hover:text-[var(--cb-text)]') }}">
                            {{ $r->room_number }}
                        </a>
                    @endforeach
                </div>

                <x-card class="flex flex-col items-center gap-2 py-5">
                    <div class="w-full flex justify-between text-[13px] font-semibold text-[var(--text-2)]">
                        <span>Kamar {{ $room->room_number }}</span>
                        <span>{{ $room->activeContract->tenant->name }}</span>
                    </div>
                    <div class="oke-meter-window mt-1" aria-hidden="true">
                        <template x-for="(d, i) in digits()" :key="i">
                            <span class="oke-meter-digit" :class="i === digits().length - 1 ? 'oke-meter-digit-last' : ''" x-text="d"></span>
                        </template>
                    </div>
                    <span class="text-[12px] font-semibold text-[var(--text-3)]">kWh</span>
                </x-card>

                <form id="meter-form" method="POST" action="{{ route('owner.meter.store') }}" class="flex flex-col gap-3">
                    @csrf
                    <input type="hidden" name="room_id" value="{{ $room->id }}">

                    <x-field label="Angka meter sekarang (kWh)" for="current_reading"
                             :error="$errors->first('current_reading')"
                             :hint="'Sebelumnya '.\App\Support\Format::number($prev).' kWh'.($lastReading ? ' · dicatat '.\App\Support\Format::dateShort($lastReading->reading_date) : ' · angka awal kamar')">
                        <input id="current_reading" name="current_reading" type="number" step="0.01" min="{{ $prev }}" x-model="val"
                               class="oke-input mono text-[18px]" autofocus required>
                    </x-field>

                    <div x-show="val !== '' && !isValid()" x-cloak>
                        <p class="text-[12.5px] font-semibold text-[var(--late)]">Tidak boleh lebih kecil dari catatan sebelumnya ({{ \App\Support\Format::number($prev) }}).</p>
                    </div>

                    <div x-show="isValid()" x-cloak>
                        <x-card>
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <span class="block text-[14px] font-semibold">Pemakaian</span>
                                    <small class="text-[12.5px] text-[var(--text-3)]" x-text="kwh().toLocaleString('id-ID') + ' kWh × ' + fmt(rate)"></small>
                                </div>
                                <span class="num text-[18px] font-semibold" x-text="fmt(cost())"></span>
                            </div>
                        </x-card>
                    </div>

                    <div x-show="isValid() && kwh() > 600" x-cloak>
                        <x-callout tone="pending">Pemakaian di atas 600 kWh jauh dari biasanya. Periksa lagi angkanya.</x-callout>
                    </div>

                    @if($existing)
                        <x-callout tone="neutral" icon="check">Sudah dicatat {{ \App\Support\Format::dateShort($existing->reading_date) }}. Menyimpan lagi akan memperbarui angka.</x-callout>
                    @endif
                </form>
            </main>

            <x-action-bar>
                <button type="submit" form="meter-form" :disabled="!isValid()" class="oke-btn oke-btn-primary w-full">
                    {{ $nextRoom ? "Simpan, lanjut kamar {$nextRoom->room_number}" : 'Simpan' }}
                    @if($nextRoom)<x-icon name="chevron-right" class="w-4 h-4" />@endif
                </button>
            </x-action-bar>
        </div>
    @endif
</x-layouts.owner>
