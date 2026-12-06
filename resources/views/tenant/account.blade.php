<x-layouts.tenant title="Akun" :tabs="true">
    <x-page-hero title="Akun" />

    <div x-data="{ reqOpen: false, cancelOpen: false }">
        <main class="px-5 pb-8 flex flex-col gap-5">
            @include('shared.account-section', ['subtitle' => $room && $property ? "Kamar {$room->room_number} · {$property->name}" : 'Penghuni'])

            @if($contract && $room && $property)
                <x-section title="Sewa">
                    <x-card>
                        @php
                            $items = [
                                ['label' => 'Mulai', 'value' => \App\Support\Format::date($contract->start_date)],
                                ['label' => 'Berakhir', 'value' => \App\Support\Format::date($end)],
                                ['label' => 'Bayar', 'value' => $schedule->cycleLabel($contract->cycle_months)],
                                ['label' => 'Sewa per bulan', 'value' => \App\Support\Format::rupiah($contract->rent)],
                            ];
                            if ($contract->deposit > 0) {
                                $items[] = ['label' => 'Deposit', 'hint' => 'Dikembalikan saat check-out', 'value' => \App\Support\Format::rupiah($contract->deposit)];
                            }
                        @endphp
                        <x-desc-list :items="$items" />
                    </x-card>

                    @if($contract->end_requested_at)
                        <x-callout tone="info">
                            Kamu mengajukan keluar pada <b>{{ \App\Support\Format::date($contract->planned_end_date) }}</b>. Pemilik akan menghubungimu untuk check-out{{ $contract->deposit > 0 ? ' dan pengembalian deposit' : '' }}.
                        </x-callout>
                        <button type="button" @click="cancelOpen = true" class="oke-btn oke-btn-secondary w-full">Batalkan pengajuan</button>
                    @else
                        <button type="button" @click="reqOpen = true" class="oke-btn oke-btn-secondary w-full">
                            <x-icon name="door-open" class="w-4 h-4" /> Ajukan selesai sewa
                        </button>
                    @endif
                </x-section>
            @endif

            @if(config('okekost.demo'))
                <div class="lg:hidden">
                    <x-section title="Mode demo" description="Majukan tanggal, ganti akun, atau kembalikan data contoh.">
                        <x-card>
                            <x-demo-panel />
                        </x-card>
                    </x-section>
                </div>
            @endif
        </main>

        @if($contract)
            <div x-show="reqOpen" x-cloak class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/40 p-4" role="dialog" aria-modal="true">
                <div @click.outside="reqOpen = false" class="w-full max-w-[420px] rounded-[var(--r-xl)] bg-[var(--surface)] p-5 border border-[var(--border)] shadow-2xl">
                    <h3 class="text-[18px] font-bold">Ajukan selesai sewa</h3>
                    <p class="text-[13.5px] text-[var(--text-2)] mt-1">Pemilik akan menerima pemberitahuan. Tagihan yang jatuh tempo sebelum tanggal keluar tetap perlu dibayar.</p>
                    <form method="POST" action="{{ route('tenant.end.request') }}" class="mt-4 flex flex-col gap-3">
                        @csrf
                        <x-field label="Rencana tanggal keluar" for="planned_date" :hint="'Kontrak berakhir '.\App\Support\Format::date($end)">
                            <input id="planned_date" name="planned_date" type="date" min="{{ $today->toDateString() }}" value="{{ $end->gte($today) ? $end->toDateString() : $today->toDateString() }}" class="oke-input" required>
                        </x-field>
                        <x-field label="Catatan" for="end_note" optional>
                            <textarea id="end_note" name="note" rows="2" class="oke-input min-h-[72px]" placeholder="mis. Pindah kerja ke Jakarta"></textarea>
                        </x-field>
                        <div class="flex gap-2.5 mt-1">
                            <button type="button" @click="reqOpen = false" class="oke-btn oke-btn-secondary flex-1">Batal</button>
                            <button type="submit" class="oke-btn oke-btn-primary flex-1">Kirim pengajuan</button>
                        </div>
                    </form>
                </div>
            </div>

            <div x-show="cancelOpen" x-cloak class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/40 p-4" role="dialog" aria-modal="true">
                <div @click.outside="cancelOpen = false" class="w-full max-w-[420px] rounded-[var(--r-xl)] bg-[var(--surface)] p-5 border border-[var(--border)] shadow-2xl">
                    <h3 class="text-[18px] font-bold">Batalkan pengajuan keluar?</h3>
                    <div class="flex gap-2.5 mt-5">
                        <button type="button" @click="cancelOpen = false" class="oke-btn oke-btn-secondary flex-1">Tutup</button>
                        <form method="POST" action="{{ route('tenant.end.cancel') }}" class="flex-1">
                            @csrf
                            <button type="submit" class="oke-btn oke-btn-primary w-full">Batalkan pengajuan</button>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-layouts.tenant>
