@props(['title' => 'OkeKost'])

<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#F6F3EE">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%232F5D4E'/%3E%3Cpath d='M9 15.5 16 10l7 5.5V23H9z' fill='none' stroke='%23F6F3EE' stroke-width='2.2' stroke-linejoin='round'/%3E%3C/svg%3E">
    <title>{{ $title }} — OkeKost</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body>
    <div class="oke-outer">
        <div class="oke-column">
            {{ $slot }}
        </div>
        @if(config('okekost.demo'))
            <aside class="hidden lg:block w-[280px] py-6 shrink-0" aria-label="Panel demo">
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
