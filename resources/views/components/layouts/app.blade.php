@props(['title' => 'OkeKost', 'wide' => false])

<!doctype html>
<html lang="id" data-palette="pastel" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#E6ECEF">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%231F4D6A'/%3E%3Cpath d='M9 15.5 16 10l7 5.5V23H9z' fill='none' stroke='%23F3F7F8' stroke-width='2.2' stroke-linejoin='round'/%3E%3C/svg%3E">
    <title>{{ $title }} — OkeKost</title>
    <script>
        (function () {
            try {
                var root = document.documentElement;
                var theme = localStorage.getItem('okekost-theme') === 'dark' ? 'dark' : 'light';
                var palette = localStorage.getItem('okekost-palette') || 'pastel';
                if (['pastel', 'mono', 'ocean', 'sage'].indexOf(palette) === -1) palette = 'pastel';
                root.dataset.theme = theme;
                root.dataset.palette = palette;
                root.classList.toggle('dark', theme === 'dark');
            } catch (e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="antialiased selection:bg-[var(--cb-sky)] selection:text-[#14202a]">
    <div class="cb-mesh" aria-hidden="true"><i></i><i></i><i></i></div>

    <div class="oke-outer {{ $wide ? 'lg:pl-24 lg:pr-6' : 'px-0 sm:px-4' }}">
        <div class="oke-column {{ $wide ? 'oke-column-wide' : '' }}">
            {{ $slot }}
        </div>
        @if(config('okekost.demo'))
            <aside class="hidden xl:block w-[276px] py-6 shrink-0" aria-label="Panel demo">
                <div class="sticky top-6 oke-card flex flex-col gap-4">
                    <div>
                        <b class="block text-[15px]">Mode demo</b>
                        <span class="text-[12.5px] text-[var(--text-3)]">Panel ini hanya muncul di layar lebar untuk keperluan presentasi.</span>
                    </div>
                    <x-demo-panel />
                </div>
            </aside>
        @endif
    </div>
    <x-toast />
</body>
</html>
