<x-layouts.admin title="Paket langganan" :tabs="true">
    <x-page-hero eyebrow="Admin OkeKost" title="Paket langganan" />

    <main class="px-5 pb-8 flex flex-col gap-4">
        <x-callout tone="info" icon="users">
            Paket ditentukan otomatis dari <b>jumlah kamar</b> yang didaftarkan pemilik. Tagihan bulanan = <b>kamar terisi × harga paket</b>, jadi kamar kosong tidak ditagih.
        </x-callout>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach($plans as $p)
                @php
                    $reopen = (int) session('editing_plan') === $p->id;
                    $priceTbd = $reopen ? (bool) old('price_tbd') : $p->price_per_occupied_room === null;
                    $prefix = 'plan-'.$p->id;
                @endphp

                <div class="oke-card flex flex-col justify-between gap-3" x-data="{ editing: @js($reopen), priceTbd: @js($priceTbd) }">
                    <div class="flex flex-col gap-2">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 class="text-[19px] font-bold">{{ $p->name }}</h2>
                                <p class="text-[13px] text-[var(--cb-faint)]">{{ $p->min_rooms }}–{{ $p->max_rooms }} kamar · {{ $counts[$p->id] ?? 0 }} pemilik</p>
                            </div>
                            <button id="{{ $prefix }}-edit" type="button" @click="editing = true" aria-haspopup="dialog"
                                    class="w-9 h-9 rounded-full grid place-items-center cb-well hover:bg-[var(--cb-glass-3)] transition-colors shrink-0"
                                    aria-label="Ubah paket {{ $p->name }}">
                                <x-icon name="pencil" class="w-4 h-4" />
                            </button>
                        </div>
                        <p class="text-[15px] pt-1">
                            @if($p->price_per_occupied_room === null)
                                <span class="text-[var(--cb-faint)] italic">Harga belum ditetapkan</span>
                            @else
                                <b class="num text-[22px]">{{ \App\Support\Format::rupiah($p->price_per_occupied_room) }}</b>
                                <span class="block text-[12px] text-[var(--cb-faint)]">per kamar terisi / bulan</span>
                            @endif
                        </p>
                    </div>

                    @if(! empty($p->features))
                        <ul class="text-[13px] text-[var(--cb-muted)] flex flex-col gap-1.5 pt-3 border-t border-dashed border-[var(--cb-line-2)]">
                            @foreach($p->features as $f)
                                <li>• {{ $f }}</li>
                            @endforeach
                        </ul>
                    @endif

                    <x-modal :id="$prefix.'-dialog'" :title="'Paket '.$p->name" open-var="editing" :return-to="$prefix.'-edit'">
                        <p class="text-[13px] text-[var(--text-2)] mt-1">Rentang kamar antar paket harus bersambung tanpa celah.</p>
                        @if($reopen && session('error'))
                            <p role="alert" tabindex="-1" autofocus class="mt-3 text-[13px] font-semibold text-[var(--late)]">{{ session('error') }}</p>
                        @endif

                        <form method="POST" action="{{ route('admin.plans.update', $p) }}" class="mt-4 flex flex-col gap-3">
                            @csrf
                            @method('PUT')
                            <div class="grid grid-cols-2 gap-3">
                                <x-field label="Dari kamar" :for="$prefix.'-min'" :error="$reopen ? $errors->first('min_rooms') : null">
                                    <input id="{{ $prefix }}-min" name="min_rooms" type="number" min="1" max="100"
                                           value="{{ $reopen ? old('min_rooms') : $p->min_rooms }}" class="oke-input mono" required
                                           @if(! $reopen || ! session('error')) autofocus @endif>
                                </x-field>
                                <x-field label="Sampai kamar" :for="$prefix.'-max'" :error="$reopen ? $errors->first('max_rooms') : null">
                                    <input id="{{ $prefix }}-max" name="max_rooms" type="number" min="1" max="100"
                                           value="{{ $reopen ? old('max_rooms') : $p->max_rooms }}" class="oke-input mono" required>
                                </x-field>
                            </div>
                            <label class="flex items-start justify-between gap-3 cursor-pointer p-3 rounded-[var(--r-md)] bg-[var(--surface-sunken)]">
                                <span>
                                    <b class="block text-[14px]">Harga belum ditetapkan</b>
                                    <small class="text-[12px] text-[var(--text-3)]">Aktifkan selama riset harga belum selesai.</small>
                                </span>
                                <input type="checkbox" name="price_tbd" value="1" x-model="priceTbd" @checked($priceTbd) class="mt-1 w-5 h-5 accent-[var(--accent)]">
                            </label>
                            <div x-show="!priceTbd">
                                <x-field label="Harga per kamar terisi / bulan (Rp)" :for="$prefix.'-price'" :error="$reopen ? $errors->first('price_per_occupied_room') : null">
                                    <input id="{{ $prefix }}-price" name="price_per_occupied_room" type="number" min="0" max="1000000"
                                           value="{{ $reopen ? old('price_per_occupied_room') : $p->price_per_occupied_room }}"
                                           :disabled="priceTbd" :required="!priceTbd" class="oke-input mono">
                                </x-field>
                            </div>
                            <div class="flex gap-2.5 mt-1">
                                <button type="button" @click="editing = false" class="oke-btn oke-btn-secondary flex-1">Batal</button>
                                <button type="submit" class="oke-btn oke-btn-primary flex-1">Simpan</button>
                            </div>
                        </form>
                    </x-modal>
                </div>
            @endforeach
        </div>
    </main>
</x-layouts.admin>
