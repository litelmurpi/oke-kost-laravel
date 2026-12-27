<x-layouts.app title="Aktifkan akun penghuni">
    <x-top-bar :back="route('login')" title="Aktifkan akun penghuni" />
    <main class="px-5 py-6 flex flex-col gap-5 flex-1">
        <x-card class="p-6 flex flex-col gap-5">
            <div class="flex flex-col gap-1">
                <h2 class="text-[22px] font-bold tracking-tight">Masukkan kode dari pemilik kos</h2>
                <p class="text-[14px] text-[var(--cb-muted)]">Kode 8 karakter diberikan saat check-in. Setelah aktif, kamu bisa melihat tagihan, kirim bukti bayar, dan melapor keluhan.</p>
            </div>

            <form method="POST" action="{{ route('activate.store') }}" class="flex flex-col gap-4" novalidate>
                @csrf
                <x-field label="Kode aktivasi" for="code" :error="$errors->first('code')">
                    <div class="relative">
                        <x-icon name="key-round" class="w-4 h-4 text-[var(--cb-faint)] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input id="code" name="code" type="text" value="{{ old('code') }}" maxlength="8" autocomplete="one-time-code"
                               placeholder="KP43B004" class="oke-input pl-10 mono uppercase tracking-[0.2em]" required>
                    </div>
                </x-field>

                <x-field label="Nomor HP" for="phone" :error="$errors->first('phone')" hint="Sama dengan nomor yang kamu berikan ke pemilik.">
                    <div class="relative">
                        <x-icon name="phone" class="w-4 h-4 text-[var(--cb-faint)] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" class="oke-input pl-10" required>
                    </div>
                </x-field>

                <x-field label="Email untuk masuk" for="email" :error="$errors->first('email')">
                    <div class="relative">
                        <x-icon name="mail" class="w-4 h-4 text-[var(--cb-faint)] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" class="oke-input pl-10" required>
                    </div>
                </x-field>

                <x-field label="Buat kata sandi" for="password" :error="$errors->first('password')" hint="Minimal 8 karakter dan mengandung angka.">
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

                <button type="submit" class="oke-btn oke-btn-primary w-full mt-1">Aktifkan akun</button>
            </form>
        </x-card>

        <x-callout tone="neutral">Belum dapat kode? Minta ke pemilik kos. Kode ada di halaman kamar pada aplikasi pemilik.</x-callout>
    </main>
</x-layouts.app>
