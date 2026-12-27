<x-layouts.admin :title="$owner->business_name">
    @php
        $u = $owner->user;
        $bTone = ! $owner->is_active ? 'neutral' : ($owner->billing_status === 'overdue' ? 'late' : ($owner->billing_status === 'trial' ? 'pending' : 'ok'));
        $bLbl = ! $owner->is_active ? 'Nonaktif' : \App\Services\SubscriptionService::BILLING_STATUS_LABELS[$owner->billing_status];
    @endphp

    <div x-data="{ confirmOff: false }">
        <x-top-bar :back="route('admin.owners.index')" :title="$owner->business_name" :subtitle="'Bergabung '.\App\Support\Format::date($owner->joined_at)" />

        <main class="px-5 py-4 flex flex-col gap-5">
            <x-card>
                <div class="flex items-center gap-3">
                    <x-avatar :name="$u->name" size="lg" />
                    <div class="flex-1 min-w-0">
                        <b class="block text-[15px] truncate">{{ $u->name }}</b>
                        <small class="block text-[12.5px] text-[var(--text-3)] truncate">{{ $u->email }}</small>
                        <small class="block text-[12.5px] text-[var(--text-3)]">{{ $u->phone }}</small>
                    </div>
                    <x-badge :tone="$bTone">{{ $bLbl }}</x-badge>
                </div>
            </x-card>

            <x-card>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <b class="block text-[14.5px]">Akun aktif</b>
                        <small class="text-[12.5px] text-[var(--text-3)]">
                            {{ $owner->is_active ? 'Pemilik dan penghuninya bisa memakai OkeKost.' : 'Pemilik tidak bisa masuk sampai diaktifkan kembali.' }}
                        </small>
                    </div>
                    @if($owner->is_active)
                        <button type="button" @click="confirmOff = true" class="oke-btn oke-btn-danger oke-btn-sm shrink-0">Nonaktifkan</button>
                    @else
                        <form method="POST" action="{{ route('admin.owners.toggle', $owner) }}">
                            @csrf
                            <input type="hidden" name="is_active" value="1">
                            <button type="submit" class="oke-btn oke-btn-primary oke-btn-sm shrink-0">Aktifkan</button>
                        </form>
                    @endif
                </div>
            </x-card>

            <x-section title="Langganan">
                <x-card>
                    <x-desc-list :items="[
                        ['label' => 'Paket', 'hint' => 'Otomatis dari jumlah kamar ('.$sub['plan']->min_rooms.'–'.$sub['plan']->max_rooms.')', 'value' => $sub['plan']->name],
                        ['label' => 'Kamar terdaftar', 'value' => $sub['rooms']],
                        ['label' => 'Kamar terisi', 'value' => $sub['occupied']],
                        [
                            'label' => 'Tagihan bulan ini',
                            'hint' => $sub['plan']->price_per_occupied_room === null ? 'Harga paket belum ditetapkan' : $sub['occupied'].' × '.\App\Support\Format::rupiah($sub['plan']->price_per_occupied_room),
                            'value' => $sub['estimate'] === null ? 'Belum ditetapkan' : \App\Support\Format::rupiah($sub['estimate']),
                            'variant' => 'total',
                        ],
                    ]" />
                </x-card>

                <form method="POST" action="{{ route('admin.owners.billing', $owner) }}" class="flex flex-col gap-2">
                    @csrf
                    <span class="text-[13.5px] font-semibold">Status pembayaran</span>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach(['trial' => 'Masa coba', 'paid' => 'Aktif', 'overdue' => 'Lewat bayar'] as $val => $lbl)
                            <button type="submit" name="billing_status" value="{{ $val }}"
                                    class="py-2 rounded-[var(--r-md)] border text-[13px] font-semibold transition-colors {{ $owner->billing_status === $val ? 'bg-[var(--accent)] text-[var(--on-accent)] border-[var(--accent)]' : 'bg-[var(--surface)] border-[var(--border)] hover:bg-[var(--surface-hover)]' }}">
                                {{ $lbl }}
                            </button>
                        @endforeach
                    </div>
                    @if($owner->billing_status === 'trial' && $owner->trial_ends_at)
                        <p class="text-[12px] text-[var(--text-3)]">
                            Masa coba berakhir {{ \App\Support\Format::date($owner->trial_ends_at) }} ({{ \App\Support\Format::relativeDue($owner->trial_ends_at, $today)['label'] }}).
                        </p>
                    @endif
                </form>

                @if($sub['atCapacity'])
                    <x-callout tone="pending">Sudah mencapai batas kamar paket tertinggi.</x-callout>
                @endif
            </x-section>

            <x-section title="Properti" :description="$owner->properties->isNotEmpty() ? null : (is_array($owner->snapshot) ? 'Data ringkas: '.($owner->snapshot['city'] ?? '') : 'Pemilik belum menambahkan properti.')">
                @if($owner->properties->isNotEmpty())
                    <x-card flush>
                        <x-list>
                            @foreach($owner->properties as $p)
                                @php
                                    $rTot = $p->rooms->count();
                                    $rOcc = $p->rooms->where('status', 'occupied')->count();
                                @endphp
                                <x-list-row :title="$p->name" :subtitle="$rTot.' kamar · '.$rOcc.' terisi · '.$p->address" wrap>
                                    <x-slot:leading><x-icon-tile icon="building-2" /></x-slot:leading>
                                </x-list-row>
                            @endforeach
                        </x-list>
                    </x-card>
                @endif
            </x-section>
        </main>

        <div x-show="confirmOff" x-cloak class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/40 p-4" role="dialog" aria-modal="true">
            <div @click.outside="confirmOff = false" class="w-full max-w-[420px] rounded-[var(--r-xl)] bg-[var(--surface)] p-5 border border-[var(--border)] shadow-2xl">
                <h3 class="text-[18px] font-bold">Nonaktifkan {{ $owner->business_name }}?</h3>
                <p class="text-[14px] text-[var(--text-2)] mt-1">Pemilik tidak bisa masuk. Data kos, tagihan, dan riwayat tetap tersimpan dan kembali utuh saat diaktifkan.</p>
                <div class="flex gap-2.5 mt-5">
                    <button type="button" @click="confirmOff = false" class="oke-btn oke-btn-secondary flex-1">Batal</button>
                    <form method="POST" action="{{ route('admin.owners.toggle', $owner) }}" class="flex-1">
                        @csrf
                        <input type="hidden" name="is_active" value="0">
                        <button type="submit" class="oke-btn oke-btn-danger-solid w-full">Nonaktifkan</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layouts.admin>
