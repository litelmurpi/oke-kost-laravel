@props(['title' => 'OkeKost'])

<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#F6F3EE">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/oke-kost-icon.png') }}?v=2">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=2">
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
