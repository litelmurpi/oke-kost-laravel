<x-layouts.owner :title="$room ? 'Ubah kamar '.$room->room_number : 'Tambah kamar'">
    @php
        $editing = $room !== null;
        $selectedFacilities = old('facilities', $room?->facilities ?? ['Kasur', 'Lemari']);
        $initialExtraFees = old('extra_fees', $editing
            ? $room->extraFees->map(fn($f) => ['name' => $f->name, 'amount' => $f->amount])->values()->all()
            : []);
    @endphp
    <x-top-bar
        :back="$editing ? route('owner.rooms.show', $room) : route('owner.rooms.index')"
        :title="$editing ? 'Ubah kamar '.$room->room_number : 'Tambah kamar'"
        :subtitle="$property->name" />

    <div x-data="{ fees: @js($initialExtraFees) }" class="flex-1 flex flex-col">
        <main class="px-5 py-4 flex-1">
            <form id="room-form" method="POST" action="{{ $editing ? route('owner.rooms.update', $room) : route('owner.rooms.store') }}" class="flex flex-col gap-5">
                @csrf
                @if($editing) @method('PUT') @endif

                <div class="grid grid-cols-2 gap-3">
                    <x-field label="Nomor kamar" for="room_number" :error="$errors->first('room_number')">
                        <input id="room_number" name="room_number" type="text" value="{{ old('room_number', $room?->room_number ?? $suggestedNumber) }}" class="oke-input uppercase" required>
                    </x-field>
                    <x-field label="Lantai" for="floor" :error="$errors->first('floor')">
                        <input id="floor" name="floor" type="number" min="0" max="50" value="{{ old('floor', $room?->floor ?? 1) }}" class="oke-input mono" required>
                    </x-field>
                </div>

                <x-field label="Ukuran" for="size" optional>
                    <input id="size" name="size" type="text" value="{{ old('size', $room?->size) }}" placeholder="mis. 3×4 m" class="oke-input">
                </x-field>

                <x-field label="Tarif sewa per bulan (Rp)" for="rent" :error="$errors->first('rent')" :hint="$editing ? 'Penghuni yang sedang menyewa tetap membayar tarif lama.' : null">
                    <input id="rent" name="rent" type="number" min="50000" step="1000" value="{{ old('rent', $room?->rent ?? $suggestedRent) }}" class="oke-input mono" required>
                </x-field>

                <x-section title="Fasilitas">
                    <div class="flex flex-wrap gap-2">
                        @foreach($facilitiesList as $fac)
                            <label class="cursor-pointer">
                                <input type="checkbox" name="facilities[]" value="{{ $fac }}" class="peer sr-only" @checked(in_array($fac, $selectedFacilities, true))>
                                <span class="inline-flex items-center px-3 py-1.5 rounded-full text-[13px] font-medium border border-[var(--border)] bg-[var(--surface)] peer-checked:bg-[var(--accent-soft)] peer-checked:border-[var(--accent)] peer-checked:text-[var(--accent-text)] peer-checked:font-semibold">{{ $fac }}</span>
                            </label>
                        @endforeach
                    </div>
                </x-section>

                <x-section title="Biaya tambahan kamar ini" :description="'Di luar iuran rutin '.$property->name.'. Contoh: biaya listrik untuk alat besar.'">
                    <div class="flex flex-col gap-2.5">
                        <template x-for="(fee, i) in fees" :key="i">
                            <div class="flex gap-2 items-start">
                                <input :name="'extra_fees['+i+'][name]'" x-model="fee.name" type="text" placeholder="mis. Listrik alat besar" class="oke-input flex-1">
                                <input :name="'extra_fees['+i+'][amount]'" x-model="fee.amount" type="number" min="1" placeholder="Nominal" class="oke-input w-32 mono">
                                <button type="button" @click="fees.splice(i, 1)" class="w-11 h-12 rounded-[var(--r-md)] grid place-items-center text-[var(--late)] hover:bg-[var(--late-soft)] shrink-0" aria-label="Hapus biaya">
                                    <x-icon name="trash" class="w-4 h-4" />
                                </button>
                            </div>
                        </template>
                        <button type="button" @click="fees.push({ name: '', amount: '' })" class="oke-btn oke-btn-secondary oke-btn-sm self-start">
                            <x-icon name="plus" class="w-4 h-4" /> Tambah biaya
                        </button>
                    </div>
                </x-section>

                @if($property->electricity_metered)
                    <x-field label="Angka meter listrik awal (kWh)" for="meter_start" hint="Dipakai sebagai dasar pencatatan pertama.">
                        <input id="meter_start" name="meter_start" type="number" step="0.01" min="0" value="{{ old('meter_start', $room?->meter_start ?? 0) }}" class="oke-input mono">
                    </x-field>
                @endif
            </form>
        </main>

        <x-action-bar>
            <button type="submit" form="room-form" class="oke-btn oke-btn-primary w-full">
                {{ $editing ? 'Simpan perubahan' : 'Tambah kamar' }}
            </button>
        </x-action-bar>
    </div>
</x-layouts.owner>
