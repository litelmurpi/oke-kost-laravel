<x-layouts.owner title="Properti">
    <x-top-bar :back="route('owner.more')" title="Properti" />
    <main class="px-5 py-4 flex flex-col gap-5">
        <x-card flush>
            <x-list label="Daftar properti">
                @foreach($properties as $p)
                    @php
                        $total = $p->rooms->count();
                        $occ = $p->rooms->where('status', 'occupied')->count();
                        $isCurrent = $active && $p->id === $active->id;
                    @endphp
                    <x-list-row
                        :href="route('owner.properties.edit', $p)"
                        :title="$p->name"
                        :subtitle="$total.' kamar · '.$occ.' terisi'.($isCurrent ? ' · sedang dibuka' : '')">
                        <x-slot:leading>
                            <x-icon-tile icon="building-2" :tone="$isCurrent ? 'ok' : 'neutral'" />
                        </x-slot:leading>
                    </x-list-row>
                @endforeach
            </x-list>
        </x-card>

        <a href="{{ route('owner.properties.create') }}" class="oke-btn oke-btn-secondary w-full">
            <x-icon name="plus" class="w-4 h-4" /> Tambah properti
        </a>
    </main>
</x-layouts.owner>
