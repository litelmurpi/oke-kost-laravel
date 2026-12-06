<x-layouts.admin title="Ringkasan" :tabs="true">
    <x-page-hero eyebrow="Admin OkeKost" title="Ringkasan" />
    <main class="px-5 pb-8 flex flex-col gap-5">
        <x-card flush>
            <div class="grid grid-cols-3 divide-x divide-[var(--divider)] p-4 text-center">
                <div>
                    <span class="num text-[24px] font-semibold block">{{ $sum['activeOwners'] }}</span>
                    <span class="text-[11.5px] text-[var(--text-3)]">Pemilik aktif</span>
                </div>
                <div>
                    <span class="num text-[24px] font-semibold block">{{ \App\Support\Format::number($sum['rooms']) }}</span>
                    <span class="text-[11.5px] text-[var(--text-3)]">Kamar terkelola</span>
                </div>
                <div>
                    <span class="num text-[24px] font-semibold block">{{ $sum['retention'] === null ? '–' : round($sum['retention'] * 100).'%' }}</span>
                    <span class="text-[11.5px] text-[var(--text-3)]">Retensi</span>
                </div>
            </div>
        </x-card>

        <x-section title="Perlu perhatian">
            @if($sum['overdue']->isNotEmpty() || $sum['trialsEnding']->isNotEmpty())
                <x-card flush>
                    <x-list>
                        @foreach($sum['overdue'] as $o)
                            <x-list-row
                                :href="route('admin.owners.show', $o)"
                                :title="$o->business_name"
                                :subtitle="$o->is_active ? 'Lewat bayar langganan' : 'Lewat bayar · dinonaktifkan'">
                                <x-slot:leading><x-icon-tile icon="circle-alert" tone="late" /></x-slot:leading>
                            </x-list-row>
                        @endforeach
                        @foreach($sum['trialsEnding'] as $o)
                            <x-list-row
                                :href="route('admin.owners.show', $o)"
                                :title="$o->business_name"
                                :subtitle="'Masa coba habis '.\App\Support\Format::date($o->trial_ends_at).' · '.\App\Support\Format::relativeDue($o->trial_ends_at, $today)['label']">
                                <x-slot:leading><x-icon-tile icon="alarm-clock" tone="pending" /></x-slot:leading>
                            </x-list-row>
                        @endforeach
                    </x-list>
                </x-card>
            @else
                <p class="text-[13px] text-[var(--text-3)]">Tidak ada pemilik yang lewat bayar atau masa cobanya hampir habis.</p>
            @endif
        </x-section>

        <x-section title="Sebaran paket" actionLabel="Atur paket" :actionHref="route('admin.plans.index')">
            <x-card flush>
                <x-list>
                    @foreach($sum['byPlan'] as $row)
                        @php $p = $row['plan']; @endphp
                        <x-list-row
                            :href="route('admin.plans.index')"
                            :title="$p->name"
                            :subtitle="$p->min_rooms.'–'.$p->max_rooms.' kamar · '.($p->price_per_occupied_room === null ? 'harga belum ditetapkan' : \App\Support\Format::rupiah($p->price_per_occupied_room).'/kamar terisi')">
                            <x-slot:trailing>
                                <span class="tabular font-semibold text-[var(--text)]">{{ $row['count'] }} pemilik</span>
                            </x-slot:trailing>
                        </x-list-row>
                    @endforeach
                </x-list>
            </x-card>
            <p class="text-[13px] text-[var(--text-3)]">
                @if($sum['revenue'] === null)
                    Perkiraan pendapatan bulanan muncul setelah harga paket ditetapkan. Saat ini {{ \App\Support\Format::number($sum['occupied']) }} kamar terisi di seluruh platform.
                @else
                    Perkiraan pendapatan bulan ini <b>{{ \App\Support\Format::rupiah($sum['revenue']) }}</b> dari {{ \App\Support\Format::number($sum['occupied']) }} kamar terisi.
                @endif
            </p>
        </x-section>
    </main>
</x-layouts.admin>
