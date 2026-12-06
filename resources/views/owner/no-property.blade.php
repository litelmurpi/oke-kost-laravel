<x-layouts.owner title="Beranda" :tabs="true">
    <x-page-hero title="Beranda" />
    <main class="px-5 py-4 flex flex-col gap-5">
        <x-empty-state icon="building-2" title="Belum ada properti kos" description="Tambahkan properti pertamamu (nama kos, rekening transfer, dan aturan tagihan) untuk mulai mengelola kamar.">
            <x-slot:action>
                <a href="{{ route('owner.properties.create') }}" class="oke-btn oke-btn-primary">
                    <x-icon name="plus" class="w-4 h-4" /> Tambah properti
                </a>
            </x-slot:action>
        </x-empty-state>
    </main>
</x-layouts.owner>
