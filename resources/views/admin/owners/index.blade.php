<x-layouts.admin title="Pemilik" :tabs="true">
    @php
        $ownerTabs = [
            ['id' => 'all', 'label' => 'Semua', 'count' => $counts['all'], 'active' => $filter === 'all', 'href' => route('admin.owners.index', array_filter(['status' => 'all', 'q' => request('q')]))],
            ['id' => 'trial', 'label' => 'Masa coba', 'count' => $counts['trial'], 'active' => $filter === 'trial', 'href' => route('admin.owners.index', array_filter(['status' => 'trial', 'q' => request('q')]))],
            ['id' => 'paid', 'label' => 'Aktif', 'count' => $counts['paid'], 'active' => $filter === 'paid', 'href' => route('admin.owners.index', array_filter(['status' => 'paid', 'q' => request('q')]))],
            ['id' => 'overdue', 'label' => 'Lewat bayar', 'count' => $counts['overdue'], 'active' => $filter === 'overdue', 'href' => route('admin.owners.index', array_filter(['status' => 'overdue', 'q' => request('q')]))],
            ['id' => 'inactive', 'label' => 'Nonaktif', 'count' => $counts['inactive'], 'active' => $filter === 'inactive', 'href' => route('admin.owners.index', array_filter(['status' => 'inactive', 'q' => request('q')]))],
        ];
    @endphp

    <div x-data="{ addOpen: {{ $errors->any() ? 'true' : 'false' }} }">
        <x-page-hero eyebrow="Admin OkeKost" title="Pemilik">
            <x-slot:actions>
                <button type="button" @click="addOpen = true" class="cb-btn cb-btn-ink cb-btn-sm" aria-label="Tambah pemilik">
                    <x-icon name="plus" class="w-4 h-4" />
                    <span class="hidden sm:inline">Tambah pemilik</span>
                </button>
            </x-slot:actions>
        </x-page-hero>

        <main class="px-5 pb-8 flex flex-col gap-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <x-segmented label="Filter pemilik" :items="$ownerTabs" />

                <form method="GET" action="{{ route('admin.owners.index') }}" class="lg:w-[280px]">
                    <input type="hidden" name="status" value="{{ $filter }}">
                    <div class="relative">
                        <x-icon name="search" class="w-4 h-4 text-[var(--cb-faint)] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama kos, pemilik, email" aria-label="Cari pemilik" class="oke-input rounded-full pl-10">
                    </div>
                </form>
            </div>

            @if($shown->isNotEmpty())
                <x-card flush>
                    <x-list label="Daftar pemilik">
                        @foreach($shown as $r)
                            @php
                                $o = $r['owner'];
                                $u = $r['user'];
                                $bTone = ! $o->is_active ? 'neutral' : ($o->billing_status === 'overdue' ? 'late' : ($o->billing_status === 'trial' ? 'pending' : 'ok'));
                                $bLbl = ! $o->is_active ? 'Nonaktif' : \App\Services\SubscriptionService::BILLING_STATUS_LABELS[$o->billing_status];
                            @endphp
                            <x-list-row
                                :href="route('admin.owners.show', $o)"
                                :title="$o->business_name"
                                :subtitle="$u->name.' · '.$r['plan']->name.' · '.$r['occupied'].'/'.$r['rooms'].' terisi'"
                                wrap>
                                <x-slot:leading><x-avatar :name="$u->name" /></x-slot:leading>
                                <x-slot:trailing><x-status-dot :tone="$bTone" :label="$bLbl" /></x-slot:trailing>
                            </x-list-row>
                        @endforeach
                    </x-list>
                </x-card>
            @else
                <x-card>
                    <x-empty-state icon="search" title="Tidak ada pemilik yang cocok" />
                </x-card>
            @endif
        </main>

        {{-- Corbel Floating Side Sheet Tambah Pemilik --}}
        <x-sheet openVar="addOpen" title="Tambah pemilik" subtitle="Akun langsung aktif dengan masa coba 14 hari.">
            <form id="add-owner-form" method="POST" action="{{ route('admin.owners.store') }}" class="flex flex-col gap-3.5">
                @csrf
                <x-field label="Nama usaha kos" for="new_biz" :error="$errors->first('business_name')">
                    <input id="new_biz" name="business_name" type="text" value="{{ old('business_name') }}" class="oke-input" required>
                </x-field>
                <x-field label="Nama pemilik" for="new_name" :error="$errors->first('name')">
                    <input id="new_name" name="name" type="text" value="{{ old('name') }}" class="oke-input" required>
                </x-field>
                <x-field label="Email" for="new_email" :error="$errors->first('email')">
                    <input id="new_email" name="email" type="email" value="{{ old('email') }}" class="oke-input" required>
                </x-field>
                <x-field label="Nomor HP" for="new_phone" :error="$errors->first('phone')">
                    <input id="new_phone" name="phone" type="tel" value="{{ old('phone') }}" class="oke-input" required>
                </x-field>
                <x-field label="Kata sandi awal" for="new_pw" :error="$errors->first('password')" hint="Minimal 8 karakter dan mengandung angka.">
                    <input id="new_pw" name="password" type="text" class="oke-input" required>
                </x-field>
                <input type="hidden" name="password_confirmation" value="" id="new_pw_conf">
            </form>
            <x-slot:footer>
                <button type="button" @click="addOpen = false" class="oke-btn oke-btn-secondary oke-btn-sm">Batal</button>
                <button type="submit" form="add-owner-form" onclick="document.getElementById('new_pw_conf').value = document.getElementById('new_pw').value" class="oke-btn oke-btn-primary oke-btn-sm">Buat akun</button>
            </x-slot:footer>
        </x-sheet>
    </div>
</x-layouts.admin>
