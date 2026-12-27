<x-layouts.tenant title="Laporkan masalah">
    <x-top-bar :back="route('tenant.tickets.index')" title="Laporkan masalah" />

    <main class="px-5 py-4 flex-1">
        <form id="ticket-form" method="POST" action="{{ route('tenant.tickets.store') }}" enctype="multipart/form-data" class="flex flex-col gap-4">
            @csrf

            <x-field label="Kategori" for="category" :error="$errors->first('category')">
                <select id="category" name="category" class="oke-input">
                    @foreach($categories as $key => $lbl)
                        <option value="{{ $key }}" @selected(old('category', 'fasilitas') === $key)>{{ $lbl }}</option>
                    @endforeach
                </select>
            </x-field>

            <x-field label="Judul singkat" for="title" :error="$errors->first('title')">
                <input id="title" name="title" type="text" maxlength="100" value="{{ old('title') }}" placeholder="mis. Kran air bocor" class="oke-input" required>
            </x-field>

            <x-field label="Penjelasan" for="description" :error="$errors->first('description')">
                <textarea id="description" name="description" rows="4" maxlength="500" class="oke-input min-h-[108px]" placeholder="Ceritakan bagian mana yang bermasalah dan sejak kapan..." required>{{ old('description') }}</textarea>
            </x-field>

            <x-field label="Foto kerusakan" for="photos" optional :error="$errors->first('photos.*')" hint="Maksimal 3 foto (JPG/PNG, maks 2 MB per foto).">
                <input id="photos" name="photos[]" type="file" multiple accept="image/jpeg,image/png" class="oke-input py-2.5 text-[13px]">
            </x-field>
        </form>
    </main>

    <x-action-bar>
        <button type="submit" form="ticket-form" class="oke-btn oke-btn-primary w-full">Kirim laporan</button>
    </x-action-bar>
</x-layouts.tenant>
