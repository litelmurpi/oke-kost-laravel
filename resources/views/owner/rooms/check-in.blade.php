<x-layouts.owner :title="'Check-in kamar '.$room->room_number">
    <x-top-bar :back="route('owner.rooms.show', $room)" :title="'Check-in kamar '.$room->room_number" :subtitle="$property->name" />

    <div
        x-data="{
            step: {{ $errors->hasAny(['start_date', 'cycle_months', 'term_months', 'rent', 'deposit']) ? 1 : 0 }},
            name: @js(old('name', '')),
            phone: @js(old('phone', '')),
            startDate: @js(old('start_date', $today->toDateString())),
            cycle: {{ (int) old('cycle_months', 1) }},
            term: {{ (int) old('term_months', 6) }},
            rent: {{ (int) old('rent', $room->rent) }},
            deposit: {{ (int) old('deposit', $defaultDeposit) }},
            depositOn: @js($property->deposit_enabled),
            termOpts() { return [1, 3, 6, 12].filter(m => m >= this.cycle && m % this.cycle === 0); },
            goToStep(next, form) {
                this.step = next;
                requestAnimationFrame(() => form.querySelectorAll('[data-step-heading]')[next].focus());
            },
            nextStep(form) {
                const panel = form.querySelectorAll('[data-step-panel]')[this.step];
                const invalid = [...panel.querySelectorAll('input')].find(input => !input.validity.valid);
                if (invalid) {
                    invalid.focus();
                    invalid.reportValidity();
                    return;
                }
                this.goToStep(this.step + 1, form);
            },
            setCycle(c) {
                this.cycle = c;
                if (this.term % c !== 0 || this.term < c) {
                    const opts = this.termOpts();
                    this.term = opts.includes(6) ? 6 : opts[0];
                }
            },
            fmt(n) { return 'Rp' + Math.round(n || 0).toLocaleString('id-ID'); },
            propFeesTotal: {{ $property->fees->sum('amount') + $room->extraFees->sum('amount') }},
            initialTotal() {
                return (this.rent * this.cycle) + (this.propFeesTotal * this.cycle) + (this.depositOn ? Number(this.deposit || 0) : 0);
            }
        }"
        class="flex-1 flex flex-col"
    >
        <main class="px-5 py-4 flex-1 flex flex-col gap-5">
            <ol class="grid grid-cols-3 gap-2 text-center text-[12px] font-semibold">
                <li :aria-current="step === 0 ? 'step' : null" :class="step === 0 ? 'bg-[var(--accent)] text-[var(--on-accent)]' : 'bg-[var(--surface-sunken)] text-[var(--text-2)]'" class="py-2 rounded-[var(--r-md)]">1. Penghuni</li>
                <li :aria-current="step === 1 ? 'step' : null" :class="step === 1 ? 'bg-[var(--accent)] text-[var(--on-accent)]' : 'bg-[var(--surface-sunken)] text-[var(--text-2)]'" class="py-2 rounded-[var(--r-md)]">2. Kontrak</li>
                <li :aria-current="step === 2 ? 'step' : null" :class="step === 2 ? 'bg-[var(--accent)] text-[var(--on-accent)]' : 'bg-[var(--surface-sunken)] text-[var(--text-2)]'" class="py-2 rounded-[var(--r-md)]">3. Ringkasan</li>
            </ol>

            @if($errors->any())
                <x-callout tone="late">{{ $errors->first() }}</x-callout>
            @endif

            <form id="checkin-form" x-ref="checkinForm" method="POST" action="{{ route('owner.rooms.checkin.store', $room) }}" enctype="multipart/form-data" class="flex flex-col gap-4"
                  @keydown.enter="if (step < 2 && $event.target.matches('input:not([type=file])')) { $event.preventDefault(); nextStep($el); }">
                @csrf

                <div x-show="step === 0" data-step-panel="0" class="flex flex-col gap-4">
                    <h2 tabindex="-1" data-step-heading class="sr-only">Langkah 1: Data penghuni</h2>
                    <x-field label="Nama lengkap" for="ci_name" :error="$errors->first('name')">
                        <input id="ci_name" name="name" type="text" x-model="name" minlength="2" maxlength="100" class="oke-input" required>
                    </x-field>
                    <x-field label="Nomor HP / WhatsApp" for="ci_phone" :error="$errors->first('phone')">
                        <input id="ci_phone" name="phone" type="tel" x-model="phone" pattern="(?:\+62|62|0)8[0-9\s\-]{7,14}"
                               placeholder="0812 3456 7890" class="oke-input" required>
                    </x-field>
                    <x-field label="Email" for="ci_email" optional :error="$errors->first('email')">
                        <input id="ci_email" name="email" type="email" value="{{ old('email') }}" class="oke-input">
                    </x-field>
                    <x-field label="NIK KTP (16 digit)" for="ci_id_number" optional :error="$errors->first('id_number')">
                        <input id="ci_id_number" name="id_number" type="text" inputmode="numeric" maxlength="16" value="{{ old('id_number') }}" class="oke-input mono">
                    </x-field>
                    <x-field label="Arsip foto / PDF KTP" for="ktp_photo" optional :error="$errors->first('ktp_photo')" hint="JPG, PNG, atau PDF maksimal 2 MB.">
                        <input id="ktp_photo" name="ktp_photo" type="file" accept="image/jpeg,image/png,application/pdf" class="oke-input py-2.5 text-[13px]">
                    </x-field>
                    <x-field label="Kontak darurat" for="ci_emergency" optional>
                        <input id="ci_emergency" name="emergency_contact" type="text" value="{{ old('emergency_contact') }}" placeholder="mis. 0812 3456 0000 (Ibu)" class="oke-input">
                    </x-field>
                </div>

                <div x-show="step === 1" x-cloak data-step-panel="1" class="flex flex-col gap-4">
                    <h2 tabindex="-1" data-step-heading class="sr-only">Langkah 2: Kontrak</h2>
                    <x-field label="Tanggal masuk" for="start_date" :error="$errors->first('start_date')" hint="Menjadi tanggal jatuh tempo setiap bulan.">
                        <input id="start_date" name="start_date" type="date" x-model="startDate" class="oke-input" required>
                    </x-field>

                    <x-field label="Siklus pembayaran">
                        <input type="hidden" name="cycle_months" :value="cycle">
                        <div class="grid grid-cols-3 gap-2">
                            <template x-for="c in [1, 3, 6]" :key="c">
                                <button type="button" @click="setCycle(c)"
                                        :class="cycle === c ? 'bg-[var(--accent)] text-[var(--on-accent)] border-[var(--accent)]' : 'bg-[var(--surface)] border-[var(--border)]'"
                                        class="py-2.5 rounded-[var(--r-md)] border text-[13.5px] font-semibold"
                                        x-text="c === 1 ? 'Bulanan' : 'Per ' + c + ' bln'"></button>
                            </template>
                        </div>
                    </x-field>

                    <x-field label="Lama kontrak">
                        <input type="hidden" name="term_months" :value="term">
                        <div class="flex flex-wrap gap-2">
                            <template x-for="m in termOpts()" :key="m">
                                <button type="button" @click="term = m"
                                        :class="term === m ? 'bg-[var(--accent)] text-[var(--on-accent)] border-[var(--accent)]' : 'bg-[var(--surface)] border-[var(--border)]'"
                                        class="px-4 py-2 rounded-[var(--r-md)] border text-[13.5px] font-semibold"
                                        x-text="m === 12 ? '1 tahun' : m + ' bulan'"></button>
                            </template>
                        </div>
                    </x-field>

                    <x-field label="Tarif sewa per bulan (Rp)" for="ci_rent" :error="$errors->first('rent')" hint="Dikunci sejak check-in.">
                        <input id="ci_rent" name="rent" type="number" min="50000" x-model.number="rent" class="oke-input mono" required>
                    </x-field>

                    @if($property->deposit_enabled)
                        <x-field label="Deposit jaminan (Rp)" for="ci_deposit" :error="$errors->first('deposit')">
                            <input id="ci_deposit" name="deposit" type="number" min="0" x-model.number="deposit" class="oke-input mono">
                        </x-field>
                    @else
                        <input type="hidden" name="deposit" value="0">
                        <x-callout tone="neutral">Properti ini tidak memungut uang deposit saat check-in.</x-callout>
                    @endif
                </div>

                <div x-show="step === 2" x-cloak data-step-panel="2" class="flex flex-col gap-4">
                    <h2 tabindex="-1" data-step-heading class="sr-only">Langkah 3: Ringkasan</h2>
                    <x-card>
                        <dl class="flex flex-col gap-2 text-[14px]">
                            <div class="flex justify-between"><dt class="text-[var(--text-3)]">Penghuni</dt><dd class="font-semibold" x-text="name || '-'"></dd></div>
                            <div class="flex justify-between"><dt class="text-[var(--text-3)]">No. HP</dt><dd x-text="phone || '-'"></dd></div>
                            <div class="flex justify-between"><dt class="text-[var(--text-3)]">Mulai sewa</dt><dd x-text="startDate"></dd></div>
                            <div class="flex justify-between"><dt class="text-[var(--text-3)]">Siklus · Durasi</dt><dd x-text="(cycle === 1 ? 'Bulanan' : 'Per '+cycle+' bulan') + ' · ' + (term === 12 ? '1 tahun' : term + ' bulan')"></dd></div>
                            <div class="flex justify-between pt-2 border-t border-[var(--divider)] font-bold">
                                <dt>Tagihan masuk</dt>
                                <dd class="num text-[17px]" x-text="fmt(initialTotal())"></dd>
                            </div>
                        </dl>
                    </x-card>
                    <x-callout tone="info">Kode aktivasi 8-karakter akan dibuat otomatis setelah check-in disimpan agar penghuni bisa mengaktifkan akunnya.</x-callout>
                </div>
            </form>
        </main>

        <x-action-bar>
            <button type="button" x-show="step > 0" @click="goToStep(step - 1, $refs.checkinForm)" class="oke-btn oke-btn-secondary flex-1">Kembali</button>
            <button type="button" x-show="step < 2" @click="nextStep($refs.checkinForm)" class="oke-btn oke-btn-primary flex-1">Lanjut</button>
            <button type="submit" form="checkin-form" x-show="step === 2" :disabled="step !== 2" x-cloak class="oke-btn oke-btn-primary flex-1">Simpan check-in</button>
        </x-action-bar>
    </div>
</x-layouts.owner>
