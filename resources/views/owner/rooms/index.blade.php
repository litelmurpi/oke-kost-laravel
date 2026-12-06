<x-layouts.owner title="Kamar" :tabs="true">
    <x-page-hero title="Kamar">
        <x-slot:eyebrow>
            @include('owner.partials.property-switcher', ['properties' => $properties, 'property' => $property])
        </x-slot:eyebrow>
        <x-slot:actions>
            <a href="{{ route('owner.rooms.create') }}" class="w-11 h-11 rounded-[var(--r-md)] grid place-items-center bg-[var(--surface)] border border-[var(--border)] shadow-xs hover:bg-[var(--surface-hover)]" aria-label="Tambah kamar">
                <x-icon name="plus" class="w-5 h-5" />
            </a>
        </x-slot:actions>
    </x-page-hero>

    <main class="px-5 pb-8 flex flex-col gap-4">
        <form method="GET" action="{{ route('owner.rooms.index') }}" class="flex flex-col gap-3">
            <input type="hidden" name="status" value="{{ $filter }}">
            <div class="relative">
                <x-icon name="search" class="w-4 h-4 text-[var(--text-3)] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nomor kamar atau nama penghuni" aria-label="Cari kamar" class="oke-input pl-10">
            </div>
        </form>

        <div class="flex gap-1.5 overflow-x-auto pb-1" role="tablist" aria-label="Filter status kamar">
            @foreach([
                'all' => ['Semua', $counts['all']],
                'occupied' => ['Terisi', $counts['occupied']],
                'vacant' => ['Kosong', $counts['vacant']],
                'maintenance' => ['Perbaikan', $counts['maintenance']],
            ] as $key => [$lbl, $cnt])
                <a href="{{ route('owner.rooms.index', array_filter(['status' => $key, 'q' => request('q')])) }}"
                   class="px-3 py-1.5 rounded-full text-[13px] font-semibold whitespace-nowrap border transition-colors {{ $filter === $key ? 'bg-[var(--accent)] text-[var(--on-accent)] border-[var(--accent)]' : 'bg-[var(--surface)] text-[var(--text-2)] border-[var(--border)] hover:bg-[var(--surface-hover)]' }}">
                    {{ $lbl }} <span class="opacity-75">{{ $cnt }}</span>
                </a>
            @endforeach
        </div>

        @if($counts['all'] === 0)
            <x-empty-state icon="key-round" title="Belum ada kamar" description="Tambahkan kamar beserta tarifnya. Setelah itu kamu bisa check-in penghuni.">
                <x-slot:action>
                    <a href="{{ route('owner.rooms.create') }}" class="oke-btn oke-btn-primary">
                        <x-icon name="plus" class="w-4 h-4" /> Tambah kamar
                    </a>
                </x-slot:action>
            </x-empty-state>
        @elseif($items->isEmpty())
            <x-empty-state icon="search" title="Tidak ada kamar yang cocok" :description="$q ? 'Tidak ada kamar atau penghuni yang sesuai.' : 'Belum ada kamar dengan status ini.'" />
        @else
            <div class="flex flex-col gap-4">
                @foreach($floors as $floor => $floorItems)
                    @if($floors->count() > 1)
                        <p class="text-[12px] font-bold uppercase tracking-wider text-[var(--text-3)] -mb-2">Lantai {{ $floor }}</p>
                    @endif
                    <div class="grid grid-cols-2 gap-2.5" role="list">
                        @foreach($floorItems as $item)
                            @php
                                $r = $item['room'];
                                $c = $item['contract'];
                                $t = $item['tenant'];
                                $toneClass = '';
                                if ($r->status === 'occupied') {
                                    $name = \App\Support\Format::shortName($t->name);
                                    $meta = 's.d. '.\App\Support\Format::monthShort($item['end']);
                                    if ($item['flag'] === 'late') { $meta = "Telat {$item['lateDays']} hari"; $toneClass = 'text-[var(--late)] font-semibold'; }
                                    elseif ($item['flag'] === 'pending') { $meta = 'Bukti dicek'; $toneClass = 'text-[var(--pending)] font-semibold'; }
                                    elseif ($item['flag'] === 'endRequest') { $meta = 'Ajukan keluar'; $toneClass = 'text-[var(--info)] font-semibold'; }
                                    elseif ($item['flag'] === 'ending') { $meta = 'Kontrak habis'; $toneClass = 'text-[var(--info)] font-semibold'; }
                                } elseif ($r->status === 'vacant') {
                                    $name = 'Kosong';
                                    $meta = \App\Support\Format::rupiahShort($r->rent);
                                } else {
                                    $name = 'Perbaikan';
                                    $meta = $r->maintenance_note ?: 'Perbaikan';
                                }
                                $cardBg = match($r->status) {
                                    'vacant' => 'bg-[var(--surface-sunken)] border-dashed border-[var(--border-strong)]',
                                    'maintenance' => 'bg-[var(--late-soft)]/50 border-[#e6cbc0]',
                                    default => 'bg-[var(--surface)] border-[var(--border)]',
                                };
                            @endphp
                            <div role="listitem">
                                <a href="{{ route('owner.rooms.show', $r) }}"
                                   class="flex flex-col p-3.5 rounded-[var(--r-lg)] border hover:border-[var(--border-strong)] transition-colors h-full {{ $cardBg }}">
                                    <span class="num text-[18px] font-bold text-[var(--text)]">{{ $r->room_number }}</span>
                                    <span class="text-[14px] font-semibold text-[var(--text)] truncate mt-1">{{ $name }}</span>
                                    <span class="text-[12px] truncate mt-0.5 {{ $toneClass ?: 'text-[var(--text-3)]' }}">{{ $meta }}</span>
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        @endif
    </main>
</x-layouts.owner>
