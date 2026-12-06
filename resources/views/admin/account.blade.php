<x-layouts.admin title="Akun" :tabs="true">
    <x-page-hero title="Akun" />
    <main class="px-5 pb-8 flex flex-col gap-5">
        @include('shared.account-section', ['subtitle' => 'Admin platform'])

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
</x-layouts.admin>
