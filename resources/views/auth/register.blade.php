<x-layouts.app title="Daftar sebagai pemilik">
    <x-top-bar :back="route('login')" title="Daftar sebagai pemilik" />
    <main class="px-5 py-6 flex flex-col gap-5 flex-1">
        <x-card class="p-6 flex flex-col gap-5">
            <div class="flex flex-col gap-1">
                <h2 class="text-[22px] font-bold tracking-tight">Coba gratis {{ config('okekost.trial_days', 14) }} hari</h2>
                <p class="text-[14px] text-[var(--cb-muted)]">Tanpa kartu kredit. Setelah masa coba, kamu hanya membayar untuk kamar yang terisi.</p>
            </div>

            <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-4" novalidate>
                @csrf
                <x-field label="Nama kos" for="business_name" :error="$errors->first('business_name')">
                    <input id="business_name" name="business_name" type="text" value="{{ old('business_name') }}" placeholder="mis. Kos Putri Melati" class="oke-input" required>
                </x-field>

                <x-field label="Nama lengkap" for="name" :error="$errors->first('name')">
                    <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" class="oke-input" required>
                </x-field>

                <x-field label="Email" for="email" :error="$errors->first('email')">
                    <div class="relative">
                        <x-icon name="mail" class="w-4 h-4 text-[var(--cb-faint)] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" class="oke-input pl-10" required>
                    </div>
                </x-field>

                <x-field label="Nomor HP / WhatsApp" for="phone" :error="$errors->first('phone')">
                    <div class="relative">
                        <x-icon name="phone" class="w-4 h-4 text-[var(--cb-faint)] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" placeholder="0812 3456 7890" class="oke-input pl-10" required>
                    </div>
                </x-field>

                <x-field label="Kata sandi" for="password" :error="$errors->first('password')" hint="Minimal 8 karakter dan mengandung angka.">
                    <div class="relative">
                        <x-icon name="lock" class="w-4 h-4 text-[var(--cb-faint)] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input id="password" name="password" type="password" autocomplete="new-password" class="oke-input pl-10" required>
                    </div>
                </x-field>

                <x-field label="Ulangi kata sandi" for="password_confirmation">
                    <div class="relative">
                        <x-icon name="lock" class="w-4 h-4 text-[var(--cb-faint)] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="oke-input pl-10" required>
                    </div>
                </x-field>

                <button type="submit" class="oke-btn oke-btn-primary w-full mt-1">Buat akun</button>
            </form>
        </x-card>

        <p class="text-center text-[13.5px] text-[var(--cb-muted)]">
            Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold text-[var(--accent-text)] hover:underline">Masuk</a>
        </p>
    </main>
</x-layouts.app>
