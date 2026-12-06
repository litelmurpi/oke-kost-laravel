<x-layouts.owner :title="$property ? $property->name : 'Tambah properti'">
    @php
        $editing = $property !== null;
        $st = $editing ? [
            'late_fee_enabled' => $property->late_fee_enabled,
            'late_fee_per_day' => $property->late_fee_per_day ?: 10000,
            'late_fee_grace_days' => $property->late_fee_grace_days,
            'deposit_enabled' => $property->deposit_enabled,
            'deposit_months' => $property->deposit_months ?: 1,
            'reminder_days' => $property->reminder_days ?: 14,
            'electricity_metered' => $property->electricity_metered,
            'electricity_rate_per_kwh' => $property->electricity_rate_per_kwh ?: 1444,
        ] : $defaults;

        $initialFees = old('fees', $editing
            ? $property->fees->map(fn($f) => ['name' => $f->name, 'amount' => $f->amount])->values()->all()
            : []);
    @endphp

    <x-top-bar
        :back="$editing ? route('owner.properties.index') : route('owner.more')"
        :title="$editing ? $property->name : 'Tambah properti'"
        :subtitle="$editing ? 'Data & aturan tagihan' : null" />

    <div
        x-data="{
            fees: @js($initialFees),
            lateEnabled: @js((bool) old('late_fee_enabled', $st['late_fee_enabled'])),
            depositEnabled: @js((bool) old('deposit_enabled', $st['deposit_enabled'])),
            metered: @js((bool) old('electricity_metered', $st['electricity_metered'])),
            confirmDelete: false,
            addFee() { this.fees.push({ name: '', amount: '' }); },
            removeFee(idx) { this.fees.splice(idx, 1); }
        }"
        class="flex-1 flex flex-col"
    >
        <main class="px-5 py-4 flex-1">
            <form id="prop-form" method="POST" action="{{ $editing ? route('owner.properties.update', $property) : route('owner.properties.store') }}" class="flex flex-col gap-6">
                @csrf
                @if($editing) @method('PUT') @endif

                <x-section title="Data kos">
                    <div class="flex flex-col gap-3.5">
                        <x-field label="Nama kos" for="name" :error="$errors->first('name')">
                            <input id="name" name="name" type="text" value="{{ old('name', $property?->name) }}" placeholder="mis. Kos Putri Melati" class="oke-input" required>
                        </x-field>
                        <x-field label="Alamat" for="address" :error="$errors->first('address')">
                            <textarea id="address" name="address" rows="2" class="oke-input min-h-[72px]" required>{{ old('address', $property?->address) }}</textarea>
                        </x-field>
                    </div>
                </x-section>

                <x-section title="Rekening penerima" description="Ditampilkan ke penghuni saat membayar.">
                    <div class="flex flex-col gap-3.5">
                        <x-field label="Bank" for="bank_name" :error="$errors->first('bank_name')">
                            <select id="bank_name" name="bank_name" class="oke-input">
                                @foreach($banks as $b)
                                    <option value="{{ $b }}" @selected(old('bank_name', $property?->bank_name ?? 'BCA') === $b)>{{ $b }}</option>
                                @endforeach
                            </select>
                        </x-field>
                        <x-field label="Nomor rekening" for="bank_account_number" :error="$errors->first('bank_account_number')">
                            <input id="bank_account_number" name="bank_account_number" type="text" inputmode="numeric" value="{{ old('bank_account_number', $property?->bank_account_number) }}" class="oke-input mono" required>
                        </x-field>
                        <x-field label="Atas nama" for="bank_account_holder" :error="$errors->first('bank_account_holder')">
                            <input id="bank_account_holder" name="bank_account_holder" type="text" value="{{ old('bank_account_holder', $property?->bank_account_holder ?? $ownerName) }}" class="oke-input" required>
                        </x-field>
                    </div>
                </x-section>

                <x-section title="Iuran rutin" description="Ditagihkan ke semua kamar setiap bulan, di luar sewa. Perubahan berlaku untuk tagihan berikutnya.">
                    <div class="flex flex-col gap-2.5">
                        <template x-for="(fee, i) in fees" :key="i">
                            <div class="flex gap-2 items-start">
                                <input :name="'fees['+i+'][name]'" x-model="fee.name" type="text" placeholder="mis. WiFi, Iuran pemuda" class="oke-input flex-1">
                                <input :name="'fees['+i+'][amount]'" x-model="fee.amount" type="number" min="1" placeholder="Nominal" class="oke-input w-32 mono">
                                <button type="button" @click="removeFee(i)" class="w-11 h-12 rounded-[var(--r-md)] grid place-items-center text-[var(--late)] hover:bg-[var(--late-soft)] shrink-0" aria-label="Hapus iuran">
                                    <x-icon name="trash" class="w-4 h-4" />
                                </button>
                            </div>
                        </template>
                        <button type="button" @click="addFee()" class="oke-btn oke-btn-secondary oke-btn-sm self-start">
                            <x-icon name="plus" class="w-4 h-4" /> Tambah iuran
                        </button>
                    </div>
                </x-section>

                <x-section title="Aturan tagihan">
                    <x-card class="flex flex-col divide-y divide-[var(--divider)]">
                        <div class="pb-3.5">
                            <label class="flex items-start justify-between gap-3 cursor-pointer">
                                <span>
                                    <b class="block text-[14.5px]">Denda keterlambatan</b>
                                    <small class="block text-[12.5px] text-[var(--text-3)]">Dihitung otomatis per hari setelah jatuh tempo.</small>
                                </span>
                                <input type="checkbox" name="late_fee_enabled" value="1" x-model="lateEnabled" class="mt-1 w-5 h-5 accent-[var(--accent)]">
                            </label>
                            <div x-show="lateEnabled" x-cloak class="grid grid-cols-2 gap-3 mt-3">
                                <x-field label="Denda per hari" for="late_fee_per_day" :error="$errors->first('late_fee_per_day')">
                                    <input id="late_fee_per_day" name="late_fee_per_day" type="number" min="1000" value="{{ old('late_fee_per_day', $st['late_fee_per_day']) }}" class="oke-input mono">
                                </x-field>
                                <x-field label="Toleransi (hari)" for="late_fee_grace_days">
                                    <input id="late_fee_grace_days" name="late_fee_grace_days" type="number" min="0" max="14" value="{{ old('late_fee_grace_days', $st['late_fee_grace_days']) }}" class="oke-input mono">
                                </x-field>
                            </div>
                        </div>

                        <div class="py-3.5">
                            <label class="flex items-start justify-between gap-3 cursor-pointer">
                                <span>
                                    <b class="block text-[14.5px]">Deposit saat check-in</b>
                                    <small class="block text-[12.5px] text-[var(--text-3)]">Uang jaminan, dikembalikan saat check-out setelah dipotong kerusakan.</small>
                                </span>
                                <input type="checkbox" name="deposit_enabled" value="1" x-model="depositEnabled" class="mt-1 w-5 h-5 accent-[var(--accent)]">
                            </label>
                            <div x-show="depositEnabled" x-cloak class="mt-3">
                                <x-field label="Besar deposit" for="deposit_months">
                                    <select id="deposit_months" name="deposit_months" class="oke-input">
                                        <option value="1" @selected((int) old('deposit_months', $st['deposit_months']) === 1)>1× sewa</option>
                                        <option value="2" @selected((int) old('deposit_months', $st['deposit_months']) === 2)>2× sewa</option>
                                    </select>
                                </x-field>
                            </div>
                        </div>

                        <div class="pt-3.5">
                            <label class="flex items-start justify-between gap-3 cursor-pointer">
                                <span>
                                    <b class="block text-[14.5px]">Listrik dihitung per kWh</b>
                                    <small class="block text-[12.5px] text-[var(--text-3)]">Catat meter tiap bulan; biayanya masuk ke tagihan berikutnya.</small>
                                </span>
                                <input type="checkbox" name="electricity_metered" value="1" x-model="metered" class="mt-1 w-5 h-5 accent-[var(--accent)]">
                            </label>
                            <div x-show="metered" x-cloak class="mt-3">
                                <x-field label="Tarif per kWh (Rp)" for="electricity_rate_per_kwh" :error="$errors->first('electricity_rate_per_kwh')" hint="Tarif PLN rumah tangga 1.300 VA ± Rp1.444/kWh.">
                                    <input id="electricity_rate_per_kwh" name="electricity_rate_per_kwh" type="number" min="100" max="10000" value="{{ old('electricity_rate_per_kwh', $st['electricity_rate_per_kwh']) }}" class="oke-input mono">
                                </x-field>
                            </div>
                        </div>
                    </x-card>
                </x-section>

                <x-section title="Pengingat & penerbitan tagihan" description="Tagihan terbit dan penghuni diingatkan sebelum jatuh tempo.">
                    @php $rem = (int) old('reminder_days', $st['reminder_days']); @endphp
                    <div class="grid grid-cols-3 gap-2">
                        @foreach([3 => 'H-3', 7 => 'H-7', 14 => 'H-14'] as $val => $lbl)
                            <label class="cursor-pointer">
                                <input type="radio" name="reminder_days" value="{{ $val }}" class="peer sr-only" @checked($rem === $val)>
                                <span class="block text-center py-2.5 rounded-[var(--r-md)] border border-[var(--border)] bg-[var(--surface)] text-[14px] font-semibold peer-checked:bg-[var(--accent)] peer-checked:text-[var(--on-accent)] peer-checked:border-[var(--accent)]">{{ $lbl }}</span>
                            </label>
                        @endforeach
                    </div>
                </x-section>
            </form>

            @if($editing)
                <div class="mt-5">
                    <button type="button" @click="confirmDelete = true" class="oke-btn oke-btn-danger w-full">
                        <x-icon name="trash" class="w-4 h-4" /> Hapus properti
                    </button>
                </div>
            @endif
        </main>

        <x-action-bar>
            <button type="submit" form="prop-form" class="oke-btn oke-btn-primary w-full">
                {{ $editing ? 'Simpan' : 'Tambah properti' }}
            </button>
        </x-action-bar>

        @if($editing)
            <div x-show="confirmDelete" x-cloak class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/40 p-4" role="dialog" aria-modal="true">
                <div @click.outside="confirmDelete = false" class="w-full max-w-[420px] rounded-[var(--r-xl)] bg-[var(--surface)] p-5 shadow-2xl border border-[var(--border)]">
                    <h3 class="text-[18px] font-bold">Hapus {{ $property->name }}?</h3>
                    <p class="text-[14px] text-[var(--text-2)] mt-1">Hanya properti tanpa penghuni dan tanpa riwayat tagihan yang bisa dihapus.</p>
                    <div class="flex gap-2.5 mt-5">
                        <button type="button" @click="confirmDelete = false" class="oke-btn oke-btn-secondary flex-1">Batal</button>
                        <form method="POST" action="{{ route('owner.properties.destroy', $property) }}" class="flex-1">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="oke-btn oke-btn-danger-solid w-full">Hapus</button>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-layouts.owner>
