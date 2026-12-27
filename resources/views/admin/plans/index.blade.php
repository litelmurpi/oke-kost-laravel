<x-layouts.admin title="Paket langganan" :tabs="true">
    <x-page-hero eyebrow="Admin OkeKost" title="Paket langganan" />

    <div x-data="{ editing: null }">
        <main class="px-5 pb-8 flex flex-col gap-4">
            <x-callout tone="info" icon="users">
                Paket ditentukan otomatis dari <b>jumlah kamar</b> yang didaftarkan pemilik. Tagihan bulanan = <b>kamar terisi × harga paket</b>, jadi kamar kosong tidak ditagih.
            </x-callout>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach($plans as $p)
                <x-card class="flex flex-col justify-between gap-3">
                    <div class="flex flex-col gap-2">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 class="text-[19px] font-bold">{{ $p->name }}</h2>
                                <p class="text-[13px] text-[var(--cb-faint)]">{{ $p->min_rooms }}–{{ $p->max_rooms }} kamar · {{ $counts[$p->id] ?? 0 }} pemilik</p>
                            </div>
                            <button type="button"
                                    @click="editing = { id: {{ $p->id }}, name: @js($p->name), min: {{ $p->min_rooms }}, max: {{ $p->max_rooms }}, price: {{ $p->price_per_occupied_room ?? 0 }}, tbd: {{ $p->price_per_occupied_room === null ? 'true' : 'false' }}, action: @js(route('admin.plans.update', $p)) }"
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
                </x-card>
            @endforeach
            </div>
        </main>

        <div x-show="editing !== null" x-cloak class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/40 p-4" role="dialog" aria-modal="true">
            <div @click.outside="editing = null" class="w-full max-w-[420px] rounded-[var(--r-xl)] bg-[var(--surface)] p-5 border border-[var(--border)] shadow-2xl" x-if="editing">
                <h3 class="text-[18px] font-bold" x-text="'Paket ' + editing.name"></h3>
                <p class="text-[13px] text-[var(--text-2)] mt-1">Rentang kamar antar paket harus bersambung tanpa celah.</p>
                <form method="POST" :action="editing.action" class="mt-4 flex flex-col gap-3">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-2 gap-3">
                        <x-field label="Dari kamar">
                            <input name="min_rooms" type="number" min="1" max="100" x-model="editing.min" class="oke-input mono" required>
                        </x-field>
                        <x-field label="Sampai kamar">
                            <input name="max_rooms" type="number" min="1" max="100" x-model="editing.max" class="oke-input mono" required>
                        </x-field>
                    </div>
                    <label class="flex items-start justify-between gap-3 cursor-pointer p-3 rounded-[var(--r-md)] bg-[var(--surface-sunken)]">
                        <span>
                            <b class="block text-[14px]">Harga belum ditetapkan</b>
                            <small class="text-[12px] text-[var(--text-3)]">Aktifkan selama riset harga belum selesai.</small>
                        </span>
                        <input type="checkbox" name="price_tbd" value="1" x-model="editing.tbd" class="mt-1 w-5 h-5 accent-[var(--accent)]">
                    </label>
                    <div x-show="!editing.tbd">
                        <x-field label="Harga per kamar terisi / bulan (Rp)">
                            <input name="price_per_occupied_room" type="number" min="0" x-model="editing.price" class="oke-input mono">
                        </x-field>
                    </div>
                    <div class="flex gap-2.5 mt-1">
                        <button type="button" @click="editing = null" class="oke-btn oke-btn-secondary flex-1">Batal</button>
                        <button type="submit" class="oke-btn oke-btn-primary flex-1">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.admin>
