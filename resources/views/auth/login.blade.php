<x-layouts.app title="Masuk">
    <main class="px-5 py-8 flex flex-col gap-6 flex-1" x-data="{ showPw: false }">
        <div class="flex items-center gap-2.5 text-[18px] font-bold text-[var(--text)]">
            <span class="w-9 h-9 rounded-[10px] bg-[var(--accent)] text-[var(--on-accent)] grid place-items-center" aria-hidden="true">
                <x-icon name="house" class="w-5 h-5" />
            </span>
            OkeKost
        </div>

        <div class="flex flex-col gap-1">
            <h1 class="text-[24px] font-bold">Masuk ke akunmu</h1>
            <p class="text-[14.5px] text-[var(--text-2)]">Kelola kos, atau lihat tagihan sewa dan kirim keluhan sebagai penghuni.</p>
        </div>

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-4" novalidate>
            @csrf
            <x-field label="Email atau nomor HP" for="identifier" :error="$errors->first('identifier')">
                <div class="relative">
                    <x-icon name="mail" class="w-4 h-4 text-[var(--text-3)] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input id="identifier" name="identifier" type="text" value="{{ old('identifier') }}" autocomplete="username" inputmode="email"
                           placeholder="nama@contoh.id" class="oke-input pl-10" @error('identifier') aria-invalid="true" @enderror required>
                </div>
            </x-field>

            <x-field label="Kata sandi" for="password" :error="$errors->first('password')">
                <div class="relative">
                    <x-icon name="lock" class="w-4 h-4 text-[var(--text-3)] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input id="password" name="password" :type="showPw ? 'text' : 'password'" autocomplete="current-password"
                           placeholder="Kata sandi" class="oke-input pl-10 pr-11" @error('password') aria-invalid="true" @enderror required>
                    <button type="button" @click="showPw = !showPw"
                            class="absolute right-2 top-1/2 -translate-y-1/2 w-8 h-8 grid place-items-center text-[var(--text-3)] hover:text-[var(--text)]"
                            :aria-label="showPw ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'">
                        <span x-show="!showPw"><x-icon name="eye" class="w-[18px] h-[18px]" /></span>
                        <span x-show="showPw" x-cloak><x-icon name="eye-off" class="w-[18px] h-[18px]" /></span>
                    </button>
                </div>
            </x-field>

            <button type="button"
                    onclick="window.okekostToast('Hubungi pemilik kos (untuk penghuni) atau admin OkeKost (untuk pemilik) untuk atur ulang kata sandi.', 'info')"
                    class="self-start text-[13px] font-semibold text-[var(--accent-text)] hover:underline">
                Lupa kata sandi?
            </button>

            <button type="submit" class="oke-btn oke-btn-primary w-full">Masuk</button>
        </form>

        @if(count($demoAccounts))
            <div class="flex items-center gap-3 text-[12px] text-[var(--text-3)]">
                <span class="flex-1 h-px bg-[var(--divider)]"></span>
                <span>atau</span>
                <span class="flex-1 h-px bg-[var(--divider)]"></span>
            </div>

            <section aria-labelledby="demo-h" class="flex flex-col gap-2">
                <div>
                    <b id="demo-h" class="block text-[14px]">Coba dengan akun demo</b>
                    <span class="text-[12.5px] text-[var(--text-3)]">Sandi semua akun demo: <code class="mono font-semibold">demo123</code></span>
                </div>
                <x-card flush>
                    <x-list label="Akun demo">
                        @foreach($demoAccounts as $a)
                            <div role="listitem">
                                <form method="POST" action="{{ route('demo.switch') }}">
                                    @csrf
                                    <input type="hidden" name="email" value="{{ $a['email'] }}">
                                    <button type="submit" class="flex items-center gap-3 min-h-[60px] px-4 py-3 text-left w-full hover:bg-[var(--surface-hover)] active:bg-[var(--surface-sunken)] transition-colors">
                                        <x-avatar :name="$a['name']" />
                                        <span class="flex-1 min-w-0">
                                            <span class="block text-[15px] font-semibold text-[var(--text)]">
                                                {{ $a['name'] }} <span class="text-[13px] font-normal text-[var(--text-3)]">· {{ $a['role'] }}</span>
                                            </span>
                                            <span class="block text-[13px] text-[var(--text-3)] mt-0.5">{{ $a['note'] }}</span>
                                        </span>
                                        <x-icon name="chevron-right" class="w-[18px] h-[18px] text-[#b3ada0] shrink-0" />
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </x-list>
                </x-card>
            </section>
        @endif

        <div class="text-center text-[13.5px] text-[var(--text-2)] flex flex-col gap-1.5 pt-2">
            <p>Punya kos? <a href="{{ route('register') }}" class="font-semibold text-[var(--accent-text)] hover:underline">Coba gratis {{ config('okekost.trial_days', 14) }} hari</a></p>
            <p>Penghuni baru? <a href="{{ route('activate') }}" class="font-semibold text-[var(--accent-text)] hover:underline">Aktifkan akun dengan kode</a></p>
        </div>
    </main>
</x-layouts.app>
