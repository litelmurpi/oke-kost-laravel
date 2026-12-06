<x-layouts.admin title="Pemilik" :tabs="true">
    <div x-data="{ addOpen: {{ $errors->any() ? 'true' : 'false' }} }">
        <x-page-hero eyebrow="Admin OkeKost" title="Pemilik">
            <x-slot:actions>
                <button type="button" @click="addOpen = true" class="w-11 h-11 rounded-[var(--r-md)] grid place-items-center bg-[var(--surface)] border border-[var(--border)] shadow-xs hover:bg-[var(--surface-hover)]" aria-label="Tambah pemilik">
                    <x-icon name="plus" class="w-5 h-5" />
                </button>
            </x-slot:actions>
        </x-page-hero>

        <main class="px-5 pb-8 flex flex-col gap-4">
            <form method="GET" action="{{ route('admin.owners.index') }}">
                <input type="hidden" name="status" value="{{ $filter }}">
                <div class="relative">
                    <x-icon name="search" class="w-4 h-4 text-[var(--text-3)] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama kos, pemilik, atau email" aria-label="Cari pemilik" class="oke-input pl-10">
                </div>
            </form>

            <div class="flex gap-1.5 overflow-x-auto pb-1" role="tablist">
                @foreach([
                    'all' => ['Semua', $counts['all']],
                    'trial' => ['Masa coba', $counts['trial']],
                    'paid' => ['Aktif', $counts['paid']],
                    'overdue' => ['Lewat bayar', $counts['overdue']],
                    'inactive' => ['Nonaktif', $counts['inactive']],
                ] as $key => [$lbl, $cnt])
                    <a href="{{ route('admin.owners.index', array_filter(['status' => $key, 'q' => request('q')])) }}"
                       class="px-3 py-1.5 rounded-full text-[13px] font-semibold whitespace-nowrap border transition-colors {{ $filter === $key ? 'bg-[var(--accent)] text-[var(--on-accent)] border-[var(--accent)]' : 'bg-[var(--surface)] text-[var(--text-2)] border-[var(--border)] hover:bg-[var(--surface-hover)]' }}">
                        {{ $lbl }} <span class="opacity-75">{{ $cnt }}</span>
                    </a>
                @endforeach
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
                                <x-slot:trailing><x-badge :tone="$bTone">{{ $bLbl }}</x-badge></x-slot:trailing>
                            </x-list-row>
                        @endforeach
                    </x-list>
                </x-card>
            @else
                <x-empty-state icon="search" title="Tidak ada pemilik yang cocok" />
            @endif
        </main>

        {{-- Sheet Tambah Pemilik --}}
        <div x-show="addOpen" x-cloak class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/40 p-4" role="dialog" aria-modal="true">
            <div @click.outside="addOpen = false" class="w-full max-w-[440px] max-h-[88dvh] overflow-y-auto rounded-[var(--r-xl)] bg-[var(--surface)] p-5 border border-[var(--border)] shadow-2xl">
                <h3 class="text-[18px] font-bold">Tambah pemilik</h3>
                <p class="text-[13px] text-[var(--text-2)] mt-1">Akun langsung aktif dengan masa coba 14 hari.</p>
                <form method="POST" action="{{ route('admin.owners.store') }}" class="mt-4 flex flex-col gap-3">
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
                    <div class="flex gap-2.5 mt-2">
                        <button type="button" @click="addOpen = false" class="oke-btn oke-btn-secondary flex-1">Batal</button>
                        <button type="submit" onclick="document.getElementById('new_pw_conf').value = document.getElementById('new_pw').value" class="oke-btn oke-btn-primary flex-1">Buat akun</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.admin>
