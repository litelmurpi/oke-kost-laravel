<x-layouts.app title="Masuk">
    <main class="px-5 py-8 flex flex-col gap-6 flex-1 justify-center"
          x-data="{
            showPw: false,
            dark: document.documentElement.classList.contains('dark'),
            toggleTheme() {
                this.dark = !this.dark;
                document.documentElement.dataset.theme = this.dark ? 'dark' : 'light';
                document.documentElement.classList.toggle('dark', this.dark);
                try { localStorage.setItem('okekost-theme', this.dark ? 'dark' : 'light'); } catch (e) {}
            }
          }">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center">
                <img src="{{ asset('images/oke-kost-logo.png') }}" alt="OKE kost" class="h-11 w-auto">
            </div>
            <button type="button" @click="toggleTheme()"
                    class="w-10 h-10 rounded-full oke-glass !p-0 grid place-items-center text-[var(--cb-muted)] hover:text-[var(--cb-text)]"
                    :aria-label="dark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'">
                <span x-show="!dark"><x-icon name="moon" class="w-[18px] h-[18px]" /></span>
                <span x-show="dark" x-cloak><x-icon name="sun" class="w-[18px] h-[18px]" /></span>
            </button>
        </div>

        <x-card class="p-6 flex flex-col gap-5">
            <div class="flex flex-col gap-1">
                <h1 class="text-[26px] font-bold tracking-tight">Masuk ke akunmu</h1>
                <p class="text-[14px] text-[var(--cb-muted)]">Kelola kos, atau lihat tagihan sewa dan kirim keluhan sebagai penghuni.</p>
            </div>

            <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-4" novalidate>
                @csrf
                <x-field label="Email atau nomor HP" for="identifier" :error="$errors->first('identifier')">
                    <div class="relative">
                        <x-icon name="mail" class="w-4 h-4 text-[var(--cb-faint)] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input id="identifier" name="identifier" type="text" value="{{ old('identifier') }}" autocomplete="username" inputmode="email"
                               placeholder="nama@contoh.id" class="oke-input pl-10" @error('identifier') aria-invalid="true" @enderror required>
                    </div>
                </x-field>

                <x-field label="Kata sandi" for="password" :error="$errors->first('password')">
                    <div class="relative">
                        <x-icon name="lock" class="w-4 h-4 text-[var(--cb-faint)] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input id="password" name="password" :type="showPw ? 'text' : 'password'" autocomplete="current-password"
                               placeholder="Kata sandi" class="oke-input pl-10 pr-11" @error('password') aria-invalid="true" @enderror required>
                        <button type="button" @click="showPw = !showPw"
                                class="absolute right-2 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full grid place-items-center text-[var(--cb-faint)] hover:text-[var(--cb-text)] hover:bg-[var(--cb-well)]"
                                :aria-label="showPw ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'">
                            <span x-show="!showPw"><x-icon name="eye" class="w-[18px] h-[18px]" /></span>
                            <span x-show="showPw" x-cloak><x-icon name="eye-off" class="w-[18px] h-[18px]" /></span>
                        </button>
                    </div>
                </x-field>

                <details class="text-[13px]">
                    <summary class="w-fit py-1 cursor-pointer font-semibold text-[var(--accent-text)] hover:underline">Lupa kata sandi?</summary>
                    <div class="mt-2 rounded-xl cb-well px-3 py-2 text-[var(--text-2)] space-y-1">
                        <p><b>Penghuni.</b> Hubungi pemilik kos melalui nomor yang biasa kamu gunakan untuk urusan kos.</p>
                        <p><b>Pemilik.</b> Hubungi admin OkeKost yang mendampingi pendaftaran properti.</p>
                        <p>Sebutkan email atau nomor HP yang terdaftar agar akunmu bisa ditemukan.</p>
                    </div>
                </details>

                <button type="submit" class="oke-btn oke-btn-primary w-full">Masuk</button>
            </form>
        </x-card>

        @if(count($demoAccounts))
            <div class="flex items-center gap-3 text-[12px] text-[var(--cb-faint)]">
                <span class="flex-1 h-px bg-[var(--cb-line)]"></span>
                <span>atau coba cepat</span>
                <span class="flex-1 h-px bg-[var(--cb-line)]"></span>
            </div>

            <section aria-labelledby="demo-h" class="flex flex-col gap-2">
                <div class="flex items-baseline justify-between gap-2 px-1">
                    <b id="demo-h" class="text-[14px]">Akun demo</b>
                    <span class="text-[12px] text-[var(--cb-faint)]">Sandi: <code class="mono font-semibold text-[var(--cb-text)]">demo123</code></span>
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
                                            <span class="block text-[14.5px] font-semibold text-[var(--cb-text)]">
                                                {{ $a['name'] }} <span class="text-[12.5px] font-normal text-[var(--cb-faint)]">· {{ $a['role'] }}</span>
                                            </span>
                                            <span class="block text-[12.5px] text-[var(--cb-faint)] mt-0.5">{{ $a['note'] }}</span>
                                        </span>
                                        <x-icon name="chevron-right" class="w-[18px] h-[18px] text-[var(--cb-faint)] shrink-0" />
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </x-list>
                </x-card>
            </section>
        @endif

        <div class="text-center text-[13.5px] text-[var(--cb-muted)] flex flex-col gap-1.5 pt-1">
            <p>Punya kos? <a href="{{ route('register') }}" class="font-semibold text-[var(--accent-text)] hover:underline">Coba gratis {{ config('okekost.trial_days', 14) }} hari</a></p>
            <p>Penghuni baru? <a href="{{ route('activate') }}" class="font-semibold text-[var(--accent-text)] hover:underline">Aktifkan akun dengan kode</a></p>
        </div>
    </main>
</x-layouts.app>
