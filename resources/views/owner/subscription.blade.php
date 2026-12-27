<x-layouts.owner title="Langganan OkeKost">
    @php
        $statusTone = $owner->billing_status === 'overdue' ? 'late' : ($owner->billing_status === 'trial' ? 'pending' : 'ok');
        $statusLabel = \App\Services\SubscriptionService::BILLING_STATUS_LABELS[$owner->billing_status] ?? $owner->billing_status;
    @endphp
    <x-top-bar :back="route('owner.more')" title="Langganan OkeKost" />
    <main class="px-5 py-4 flex flex-col gap-5">
        @if($owner->billing_status === 'trial' && $owner->trial_ends_at)
            <x-callout tone="pending">Masa coba gratis sampai {{ \App\Support\Format::date($owner->trial_ends_at) }}.</x-callout>
        @endif

        <x-card>
            <div class="flex items-center justify-between gap-3 mb-3">
                <div>
                    <p class="text-[12.5px] text-[var(--text-3)]">Paket saat ini</p>
                    <p class="text-[20px] font-bold">{{ $sub['plan']->name }}</p>
                </div>
                <x-badge :tone="$statusTone">{{ $statusLabel }}</x-badge>
            </div>
            <x-desc-list :items="[
                ['label' => 'Kamar terdaftar', 'hint' => 'Paket '.$sub['plan']->name.': '.$sub['plan']->min_rooms.'–'.$sub['plan']->max_rooms.' kamar', 'value' => $sub['rooms']],
                ['label' => 'Kamar terisi', 'hint' => 'Yang ditagihkan tiap bulan', 'value' => $sub['occupied']],
                [
                    'label' => 'Perkiraan tagihan bulan ini',
                    'hint' => $sub['plan']->price_per_occupied_room === null ? 'Harga per kamar sedang ditetapkan' : $sub['occupied'].' × '.\App\Support\Format::rupiah($sub['plan']->price_per_occupied_room),
                    'value' => $sub['estimate'] === null ? 'Belum ditetapkan' : \App\Support\Format::rupiah($sub['estimate']),
                    'variant' => 'total',
                ],
            ]" />
        </x-card>

        <x-section title="Cara kerja harga" description="Paket menyesuaikan jumlah kamar yang kamu daftarkan secara otomatis. Kamu hanya membayar kamar yang sedang terisi, jadi kamar kosong tidak menambah biaya.">
            <x-card flush>
                <div class="divide-y divide-[var(--divider)]">
                    @foreach($plans as $p)
                        <div class="p-4 {{ $p->id === $sub['plan']->id ? 'bg-[var(--accent-soft)]' : '' }}">
                            <div class="flex justify-between gap-3">
                                <b>{{ $p->name }}</b>
                                <span class="text-[13px] text-[var(--text-3)]">{{ $p->min_rooms }}–{{ $p->max_rooms }} kamar</span>
                            </div>
                            @if(! empty($p->features))
                                <p class="text-[13px] text-[var(--text-3)] mt-1">{{ implode(' · ', $p->features) }}</p>
                            @endif
                            <p class="text-[13px] font-semibold mt-1">
                                {{ $p->price_per_occupied_room === null ? 'Harga belum ditetapkan' : \App\Support\Format::rupiah($p->price_per_occupied_room).' per kamar terisi/bulan' }}
                            </p>
                        </div>
                    @endforeach
                </div>
            </x-card>
        </x-section>
    </main>
</x-layouts.owner>
