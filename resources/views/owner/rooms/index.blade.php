<x-layouts.owner title="Kamar" :tabs="true">
    @php
        $segItems = [
            ['id' => 'all', 'label' => 'Semua', 'count' => $counts['all'], 'active' => $filter === 'all', 'href' => route('owner.rooms.index', array_filter(['status' => 'all', 'q' => request('q')]))],
            ['id' => 'occupied', 'label' => 'Terisi', 'count' => $counts['occupied'], 'active' => $filter === 'occupied', 'href' => route('owner.rooms.index', array_filter(['status' => 'occupied', 'q' => request('q')]))],
            ['id' => 'vacant', 'label' => 'Kosong', 'count' => $counts['vacant'], 'active' => $filter === 'vacant', 'href' => route('owner.rooms.index', array_filter(['status' => 'vacant', 'q' => request('q')]))],
            ['id' => 'maintenance', 'label' => 'Perbaikan', 'count' => $counts['maintenance'], 'active' => $filter === 'maintenance', 'href' => route('owner.rooms.index', array_filter(['status' => 'maintenance', 'q' => request('q')]))],
        ];
    @endphp

    <x-page-hero title="Kamar">
        <x-slot:eyebrow>
            @include('owner.partials.property-switcher', ['properties' => $properties, 'property' => $property])
        </x-slot:eyebrow>
        <x-slot:actions>
            <a href="{{ route('owner.rooms.create') }}" class="cb-btn cb-btn-ink cb-btn-sm" aria-label="Tambah kamar">
                <x-icon name="plus" class="w-4 h-4" />
                <span class="hidden sm:inline">Tambah kamar</span>
            </a>
        </x-slot:actions>
    </x-page-hero>

    <main class="px-5 pb-8 flex flex-col gap-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <x-segmented label="Filter status kamar" :items="$segItems" />

            <form method="GET" action="{{ route('owner.rooms.index') }}" class="sm:w-[280px]">
                <input type="hidden" name="status" value="{{ $filter }}">
                <div class="relative">
                    <x-icon name="search" class="w-4 h-4 text-[var(--cb-faint)] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari kamar atau penghuni" aria-label="Cari kamar" class="oke-input rounded-full pl-10">
                </div>
            </form>
        </div>

        @if($counts['all'] === 0)
            <x-card>
                <x-empty-state icon="key-round" title="Belum ada kamar" description="Tambahkan kamar beserta tarifnya. Setelah itu kamu bisa check-in penghuni.">
                    <x-slot:action>
                        <a href="{{ route('owner.rooms.create') }}" class="oke-btn oke-btn-primary">
                            <x-icon name="plus" class="w-4 h-4" /> Tambah kamar
                        </a>
                    </x-slot:action>
                </x-empty-state>
            </x-card>
        @elseif($items->isEmpty())
            <x-card>
                <x-empty-state icon="search" title="Tidak ada kamar yang cocok" :description="$q ? 'Tidak ada kamar atau penghuni yang sesuai.' : 'Belum ada kamar dengan status ini.'" />
            </x-card>
        @else
            <div class="flex flex-col gap-5">
                @foreach($floors as $floor => $floorItems)
                    @if($floors->count() > 1)
                        <p class="text-[11.5px] font-bold uppercase tracking-wider text-[var(--cb-faint)] -mb-3">Lantai {{ $floor }}</p>
                    @endif
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3" role="list">
                        @foreach($floorItems as $item)
                            @php
                                $r = $item['room'];
                                $t = $item['tenant'];
                                $dotTone = 'ok';
                                $toneClass = '';
                                if ($r->status === 'occupied') {
                                    $name = \App\Support\Format::shortName($t->name);
                                    $meta = 's.d. '.\App\Support\Format::monthShort($item['end']);
                                    if ($item['flag'] === 'late') { $meta = "Telat {$item['lateDays']} hari"; $toneClass = 'text-[var(--cb-down)] font-semibold'; $dotTone = 'late'; }
                                    elseif ($item['flag'] === 'pending') { $meta = 'Bukti dicek'; $toneClass = 'text-[var(--cb-warn)] font-semibold'; $dotTone = 'pending'; }
                                    elseif ($item['flag'] === 'endRequest') { $meta = 'Ajukan keluar'; $toneClass = 'text-[var(--cb-sea)] font-semibold'; $dotTone = 'info'; }
                                    elseif ($item['flag'] === 'ending') { $meta = 'Kontrak habis'; $toneClass = 'text-[var(--cb-sea)] font-semibold'; $dotTone = 'info'; }
                                } elseif ($r->status === 'vacant') {
                                    $name = 'Kosong';
                                    $meta = \App\Support\Format::rupiahShort($r->rent);
                                    $dotTone = 'neutral';
                                } else {
                                    $name = 'Perbaikan';
                                    $meta = $r->maintenance_note ?: 'Perbaikan';
                                    $dotTone = 'late';
                                }
                                $cardCls = match($r->status) {
                                    'vacant' => 'rounded-[22px] p-4 bg-[var(--cb-well)] border border-dashed border-[var(--cb-line-2)] hover:bg-[var(--cb-glass)]',
                                    'maintenance' => 'rounded-[22px] p-4 bg-[var(--cb-down-soft)] ring-1 ring-[var(--cb-down)]/25 hover:-translate-y-0.5',
                                    default => 'cb-pane !p-4 hover:-translate-y-0.5',
                                };
                            @endphp
                            <div role="listitem">
                                <a href="{{ route('owner.rooms.show', $r) }}"
                                   class="flex flex-col justify-between gap-2 transition-all duration-150 h-full {{ $cardCls }}">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="num text-[20px] font-bold text-[var(--cb-text)]">{{ $r->room_number }}</span>
                                        <x-status-dot :tone="$dotTone" label="" />
                                    </div>
                                    <div class="min-w-0">
                                        <span class="block text-[14px] font-semibold text-[var(--cb-text)] truncate">{{ $name }}</span>
                                        <span class="block text-[12px] truncate mt-0.5 {{ $toneClass ?: 'text-[var(--cb-faint)]' }}">{{ $meta }}</span>
                                    </div>
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        @endif
    </main>
</x-layouts.owner>
