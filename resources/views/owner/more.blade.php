<x-layouts.owner title="Lainnya" :tabs="true">
    @php
        $user = auth()->user();
        $statusTone = $owner->billing_status === 'overdue' ? 'late' : ($owner->billing_status === 'trial' ? 'pending' : 'ok');
        $statusLabel = \App\Services\SubscriptionService::BILLING_STATUS_LABELS[$owner->billing_status] ?? $owner->billing_status;
    @endphp
    <x-page-hero title="Lainnya" />
    <main class="px-5 pb-8 flex flex-col gap-5">
        <x-card>
            <div class="flex items-center gap-3.5">
                <x-avatar :name="$user->name" size="lg" />
                <div class="min-w-0 flex-1">
                    <b class="block text-[17px] truncate">{{ $user->name }}</b>
                    <small class="block text-[13px] text-[var(--cb-faint)]">Pemilik · {{ $properties->count() }} properti · {{ $sub['rooms'] }} kamar</small>
                </div>
                <x-badge :tone="$statusTone">{{ $statusLabel }}</x-badge>
            </div>
        </x-card>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 items-start">
            @if($property)
                <x-section title="Operasional">
                    <x-card flush>
                        <x-list>
                            <x-list-row :href="route('owner.verify.index')" title="Cek bukti bayar" :subtitle="$pending ? $pending.' menunggu dicek' : 'Tidak ada yang menunggu'">
                                <x-slot:leading><x-icon-tile icon="receipt" tone="pending" /></x-slot:leading>
                            </x-list-row>
                            @if($property->electricity_metered)
                                <x-list-row :href="route('owner.meter.index')" title="Catat meter listrik" subtitle="Masukkan angka meter tiap kamar">
                                    <x-slot:leading><x-icon-tile icon="zap" tone="ok" /></x-slot:leading>
                                </x-list-row>
                            @endif
                            <x-list-row :href="route('owner.reports')" title="Laporan" subtitle="Hunian, pendapatan, ketepatan bayar">
                                <x-slot:leading><x-icon-tile icon="chart-column" tone="info" /></x-slot:leading>
                            </x-list-row>
                            <x-list-row :href="route('owner.cash-book')" title="Buku kas" subtitle="Rekap pendapatan & deposit otomatis per bulan">
                                <x-slot:leading><x-icon-tile icon="wallet" tone="ok" /></x-slot:leading>
                            </x-list-row>
                        </x-list>
                    </x-card>
                </x-section>
            @endif

            <div class="flex flex-col gap-5">
                <x-section title="Kos & langganan">
                    <x-card flush>
                        <x-list>
                            <x-list-row :href="route('owner.properties.index')" title="Properti & aturan tagihan" subtitle="Rekening, iuran, denda, deposit, pengingat">
                                <x-slot:leading><x-icon-tile icon="building-2" /></x-slot:leading>
                            </x-list-row>
                            <x-list-row
                                :href="route('owner.subscription')"
                                :title="'Paket '.$sub['plan']->name"
                                :subtitle="$owner->billing_status === 'trial' && $owner->trial_ends_at ? 'Masa coba sampai '.\App\Support\Format::date($owner->trial_ends_at) : $sub['occupied'].' kamar terisi ditagihkan'">
                                <x-slot:leading><x-icon-tile icon="credit-card" /></x-slot:leading>
                                <x-slot:trailing>
                                    <x-badge :tone="$statusTone">{{ $statusLabel }}</x-badge>
                                </x-slot:trailing>
                            </x-list-row>
                        </x-list>
                    </x-card>
                </x-section>

                <x-section title="Akun">
                    <x-card flush>
                        <x-list>
                            <x-list-row :href="route('owner.account')" title="Profil & kata sandi" :subtitle="$user->email">
                                <x-slot:leading><x-icon-tile icon="user" /></x-slot:leading>
                            </x-list-row>
                            <div role="listitem">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="flex items-center gap-3 min-h-[60px] px-4 py-3 text-left w-full hover:bg-[var(--surface-hover)] transition-colors">
                                        <x-icon-tile icon="log-out" tone="late" />
                                        <span class="text-[15px] font-semibold text-[var(--late)]">Keluar</span>
                                    </button>
                                </form>
                            </div>
                        </x-list>
                    </x-card>
                </x-section>
            </div>
        </div>

        <x-section title="Tampilan & Palet" description="Pilih palet warna dan mode terang/gelap.">
            <x-card>
                <x-palette-picker />
            </x-card>
        </x-section>

        @if(config('okekost.demo'))
            <div class="xl:hidden">
                <x-section title="Mode demo" description="Majukan tanggal, ganti akun, atau kembalikan data contoh.">
                    <x-card>
                        <x-demo-panel />
                    </x-card>
                </x-section>
            </div>
        @endif
    </main>
</x-layouts.owner>
