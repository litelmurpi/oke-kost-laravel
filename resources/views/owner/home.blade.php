<x-layouts.owner title="Beranda" :tabs="true">
    @php
        $user = auth()->user();
        $actions = [];
        if ($todo['pending']->isNotEmpty()) {
            $roomsStr = $todo['pending']->map(fn($p) => $p->invoice->contract->room->room_number)->unique()->join(', ');
            $actions[] = [
                'href' => route('owner.verify.index'),
                'icon' => 'receipt',
                'tone' => 'pending',
                'title' => $todo['pending']->count().' bukti bayar perlu dicek',
                'sub' => "Kamar {$roomsStr}",
            ];
        }
        if ($todo['late']->isNotEmpty()) {
            $roomsStr = $todo['late']->map(fn($inv) => $inv->contract->room->room_number)->unique()->join(', ');
            $actions[] = [
                'href' => route('owner.bills.index', ['status' => 'open']),
                'icon' => 'clock',
                'tone' => 'late',
                'title' => $todo['late']->count().' tagihan lewat jatuh tempo',
                'sub' => "Kamar {$roomsStr}".($property->late_fee_enabled ? ' · denda berjalan' : ''),
            ];
        }
        if ($todo['newTickets']->isNotEmpty()) {
            $subTickets = $todo['newTickets']->map(fn($t) => "Kamar {$t->contract->room->room_number} · {$t->title}")->join(' · ');
            $actions[] = [
                'href' => $todo['newTickets']->count() === 1
                    ? route('owner.tickets.show', $todo['newTickets']->first())
                    : route('owner.tickets.index', ['status' => 'new']),
                'icon' => 'message-square',
                'tone' => 'info',
                'title' => $todo['newTickets']->count().' keluhan baru',
                'sub' => $subTickets,
            ];
        }
        foreach ($todo['endRequests'] as $c) {
            $actions[] = [
                'href' => route('owner.rooms.show', $c->room),
                'icon' => 'door-open',
                'tone' => 'info',
                'title' => \App\Support\Format::shortName($c->tenant->name).' ingin selesai sewa',
                'sub' => "Kamar {$c->room->room_number} · keluar ".\App\Support\Format::date($c->planned_end_date),
            ];
        }
        if ($ending->isNotEmpty()) {
            $roomsStr = $ending->map(fn($x) => 'Kamar '.$x['contract']->room->room_number)->join(', ');
            $actions[] = [
                'href' => route('owner.reports'),
                'icon' => 'calendar-clock',
                'tone' => 'info',
                'title' => $ending->count().' kontrak berakhir ≤ 30 hari',
                'sub' => $roomsStr.' · tanyakan perpanjangan',
            ];
        }
        if ($meterProg && $meterProg['remaining'] > 0) {
            $actions[] = [
                'href' => route('owner.meter.index'),
                'icon' => 'zap',
                'tone' => 'ok',
                'title' => 'Catat meter listrik',
                'sub' => $meterProg['remaining'].' kamar lagi untuk '.\App\Support\Format::monthName($month.'-01'),
            ];
        }

        $unseen = $todo['endRequests']->where('end_request_seen', false)->count()
            + $todo['newTickets']->count()
            + $todo['pending']->count();
        $pctCollected = $inc['billed'] > 0 ? min(100, round(($inc['collected'] / $inc['billed']) * 100)) : 0;
        $occTotal = max(1, $occ['total']);
    @endphp

    <div x-data="{ notifOpen: false }">
        <header class="px-5 pt-5 pb-2 flex items-center gap-3">
            <x-avatar :name="$user->name" />
            <div class="flex-1 min-w-0">
                <div class="text-[12.5px] text-[var(--text-3)]">
                    @include('owner.partials.property-switcher', ['properties' => $properties, 'property' => $property])
                </div>
                <h1 class="text-[20px] font-bold truncate">
                    {{ \App\Support\Format::greeting() }}, {{ explode(' ', $user->name)[0] }}
                </h1>
            </div>
            <button type="button" @click="notifOpen = true"
                    class="relative w-11 h-11 rounded-[var(--r-md)] grid place-items-center hover:bg-[var(--surface-sunken)]"
                    aria-label="Pemberitahuan">
                <x-icon name="bell" class="w-5 h-5" />
                @if($unseen > 0)
                    <span class="absolute top-1.5 right-1.5 min-w-[16px] h-4 px-1 rounded-full bg-[var(--late)] text-white text-[10px] font-bold grid place-items-center">{{ $unseen }}</span>
                @endif
            </button>
        </header>

        <main class="px-5 pb-6 flex flex-col gap-5">
            <p class="text-[13px] text-[var(--text-3)]">{{ \App\Support\Format::dateLong($today) }}</p>

            <x-card flush>
                <div class="grid grid-cols-2 divide-x divide-[var(--divider)] p-4">
                    <div class="pr-3">
                        <span class="block text-[12px] text-[var(--text-3)]">Hunian</span>
                        <span class="num text-[28px] font-semibold leading-tight block mt-0.5">
                            {{ round($occ['rate'] * 100) }}<sup class="text-[14px]">%</sup>
                        </span>
                        <span class="block text-[12.5px] text-[var(--text-3)] mt-0.5">{{ $occ['occupied'] }} dari {{ $occ['total'] }} kamar</span>
                    </div>
                    <div class="pl-4">
                        <span class="block text-[12px] text-[var(--text-3)]">Terkumpul {{ \App\Support\Format::monthName($month.'-01') }}</span>
                        <div class="mt-1"><x-money :value="$inc['collected']" size="lg" /></div>
                        <span class="block text-[12.5px] text-[var(--text-3)] mt-0.5">dari {{ \App\Support\Format::rupiah($inc['billed']) }}</span>
                    </div>
                </div>

                <div class="px-4 py-3 border-t border-[var(--divider)] flex flex-col gap-2.5">
                    <div class="h-2.5 rounded-full overflow-hidden flex bg-[var(--surface-sunken)]" role="img" aria-label="Status kamar">
                        @if($occ['occupied'] > 0)
                            <span style="width: {{ ($occ['occupied'] / $occTotal) * 100 }}%; background: var(--accent);"></span>
                        @endif
                        @if($occ['vacant'] > 0)
                            <span style="width: {{ ($occ['vacant'] / $occTotal) * 100 }}%; background: #D8D0C1;"></span>
                        @endif
                        @if($occ['maintenance'] > 0)
                            <span style="width: {{ ($occ['maintenance'] / $occTotal) * 100 }}%; background: var(--late);"></span>
                        @endif
                    </div>
                    <div class="flex flex-wrap gap-3 text-[12px] text-[var(--text-2)]">
                        <span class="inline-flex items-center gap-1.5"><i class="w-2 h-2 rounded-full inline-block" style="background: var(--accent);"></i> <b>{{ $occ['occupied'] }}</b> terisi</span>
                        <span class="inline-flex items-center gap-1.5"><i class="w-2 h-2 rounded-full inline-block" style="background: #D8D0C1;"></i> <b>{{ $occ['vacant'] }}</b> kosong</span>
                        <span class="inline-flex items-center gap-1.5"><i class="w-2 h-2 rounded-full inline-block" style="background: var(--late);"></i> <b>{{ $occ['maintenance'] }}</b> perbaikan</span>
                    </div>
                </div>

                <div class="px-4 py-3 border-t border-[var(--divider)] flex flex-col gap-2">
                    <div class="h-2 rounded-full overflow-hidden bg-[var(--surface-sunken)]" role="progressbar" aria-valuenow="{{ $pctCollected }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="h-full bg-[var(--accent)]" style="width: {{ $pctCollected }}%"></div>
                    </div>
                    <div class="grid grid-cols-4 text-[12px] text-[var(--text-2)] gap-1">
                        <span><b>{{ $inc['counts']['paid'] }}</b> lunas</span>
                        <span><b>{{ $inc['counts']['pending'] }}</b> dicek</span>
                        <span><b>{{ $inc['counts']['due'] }}</b> belum</span>
                        <span class="{{ $inc['counts']['late'] ? 'text-[var(--late)] font-semibold' : '' }}"><b>{{ $inc['counts']['late'] }}</b> telat</span>
                    </div>
                </div>
            </x-card>

            <x-section title="Perlu tindakan">
                @if(count($actions))
                    <x-card flush>
                        <x-list>
                            @foreach($actions as $a)
                                <x-list-row :href="$a['href']" :title="$a['title']" :subtitle="$a['sub']">
                                    <x-slot:leading>
                                        <x-icon-tile :icon="$a['icon']" :tone="$a['tone']" />
                                    </x-slot:leading>
                                </x-list-row>
                            @endforeach
                        </x-list>
                    </x-card>
                @else
                    <x-card>
                        <div class="flex gap-3 items-center">
                            <x-icon-tile icon="circle-check" tone="ok" />
                            <div>
                                <p class="font-semibold text-[15px]">Semua beres</p>
                                <p class="text-[13px] text-[var(--text-3)]">Tidak ada bukti, tunggakan, atau keluhan yang menunggu.</p>
                            </div>
                        </div>
                    </x-card>
                @endif
            </x-section>

            <x-section
                :title="'Jatuh tempo '.$property->reminder_days.' hari ke depan'"
                :description="$upcoming->isNotEmpty() ? 'Tagihan sudah terbit dan bisa dilihat penghuni.' : null"
                :actionLabel="$upcoming->isNotEmpty() ? 'Semua tagihan' : null"
                :actionHref="route('owner.bills.index')">
                @if($upcoming->isNotEmpty())
                    <x-card flush>
                        <x-list>
                            @foreach($upcoming->take(5) as $inv)
                                @php
                                    $rel = \App\Support\Format::relativeDue($inv->due_date, $today);
                                    $tot = app(\App\Services\BillingService::class)->total($inv, $property, $today);
                                @endphp
                                <x-list-row
                                    :href="route('owner.bills.show', $inv)"
                                    :title="\App\Support\Format::shortName($inv->contract->tenant->name)"
                                    :subtitle="\App\Support\Format::dateShort($inv->due_date).' · '.$rel['label']">
                                    <x-slot:leading>
                                        <span class="w-9 h-9 rounded-[10px] grid place-items-center bg-[var(--surface-sunken)] num font-semibold text-[14px] shrink-0">{{ $inv->contract->room->room_number }}</span>
                                    </x-slot:leading>
                                    <x-slot:trailing>
                                        <x-money :value="$tot" size="sm" />
                                    </x-slot:trailing>
                                </x-list-row>
                            @endforeach
                        </x-list>
                    </x-card>
                @else
                    <p class="text-[13px] text-[var(--text-3)]">Tidak ada tagihan yang jatuh tempo dalam {{ $property->reminder_days }} hari ke depan.</p>
                @endif
            </x-section>
        </main>

        {{-- Sheet Pemberitahuan --}}
        <div x-show="notifOpen" x-cloak class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/40 p-4" role="dialog" aria-modal="true">
            <div @click.outside="notifOpen = false" class="w-full max-w-[440px] rounded-[var(--r-xl)] bg-[var(--surface)] border border-[var(--border)] shadow-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-[var(--divider)] flex items-center justify-between">
                    <div>
                        <h3 class="text-[17px] font-bold">Pemberitahuan</h3>
                        <p class="text-[12.5px] text-[var(--text-3)]">Hal yang butuh perhatianmu hari ini.</p>
                    </div>
                    <button type="button" @click="notifOpen = false" class="w-9 h-9 rounded-full grid place-items-center hover:bg-[var(--surface-sunken)]" aria-label="Tutup">
                        <x-icon name="x" class="w-5 h-5" />
                    </button>
                </div>
                <div class="max-h-[65dvh] overflow-y-auto">
                    @if(count($actions))
                        <x-list>
                            @foreach($actions as $a)
                                <x-list-row :href="$a['href']" :title="$a['title']" :subtitle="$a['sub']">
                                    <x-slot:leading>
                                        <x-icon-tile :icon="$a['icon']" :tone="$a['tone']" />
                                    </x-slot:leading>
                                </x-list-row>
                            @endforeach
                        </x-list>
                    @else
                        <div class="p-5 flex items-center gap-3">
                            <x-icon-tile icon="calendar-clock" />
                            <p class="text-[14px] text-[var(--text-3)]">Tidak ada pemberitahuan baru.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-layouts.owner>
