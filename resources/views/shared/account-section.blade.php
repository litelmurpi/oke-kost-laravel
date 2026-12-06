@props(['subtitle'])

@php $user = auth()->user(); @endphp

<x-card>
    <div class="flex items-center gap-3.5">
        <x-avatar :name="$user->name" size="lg" />
        <div class="min-w-0 flex-1">
            <b class="block text-[16px] truncate">{{ $user->name }}</b>
            <small class="block text-[13px] text-[var(--text-3)] truncate">{{ $subtitle }}</small>
            <small class="block text-[12.5px] text-[var(--text-3)] truncate">{{ $user->email }}</small>
        </div>
    </div>
</x-card>

<x-section title="Data profil">
    <x-card>
        <form method="POST" action="{{ route('account.profile') }}" class="flex flex-col gap-3.5">
            @csrf
            @method('PUT')
            <x-field label="Nama lengkap" for="acc_name" :error="$errors->first('name')">
                <input id="acc_name" name="name" type="text" value="{{ old('name', $user->name) }}" class="oke-input" required>
            </x-field>
            <x-field label="Nomor HP" for="acc_phone" :error="$errors->first('phone')">
                <input id="acc_phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" class="oke-input" required>
            </x-field>
            <button type="submit" class="oke-btn oke-btn-secondary w-full">Simpan profil</button>
        </form>
    </x-card>
</x-section>

<x-section title="Ubah kata sandi">
    <x-card>
        <form method="POST" action="{{ route('account.password') }}" class="flex flex-col gap-3.5">
            @csrf
            @method('PUT')
            <x-field label="Kata sandi saat ini" for="current_password" :error="$errors->first('current_password')">
                <input id="current_password" name="current_password" type="password" autocomplete="current-password" class="oke-input" required>
            </x-field>
            <x-field label="Kata sandi baru" for="new_password" :error="$errors->first('password')" hint="Minimal 8 karakter dan mengandung angka.">
                <input id="new_password" name="password" type="password" autocomplete="new-password" class="oke-input" required>
            </x-field>
            <x-field label="Ulangi kata sandi baru" for="new_password_confirmation">
                <input id="new_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="oke-input" required>
            </x-field>
            <button type="submit" class="oke-btn oke-btn-secondary w-full">Ganti kata sandi</button>
        </form>
    </x-card>
</x-section>

<form method="POST" action="{{ route('logout') }}">
    @csrf
    <button type="submit" class="oke-btn oke-btn-danger w-full">
        <x-icon name="log-out" class="w-4 h-4" /> Keluar
    </button>
</form>
